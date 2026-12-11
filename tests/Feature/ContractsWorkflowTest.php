<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Contract;
use App\Models\ContractFolder;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Intern;
use App\Models\Role;
use App\Models\User;
use App\Services\ContractDocumentService;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ContractsWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        (new RoleAndPermissionSeeder)->run();
        Storage::fake('local');
    }

    public function test_send_to_all_targets_only_active_employee_and_intern_profiles(): void
    {
        $hr = $this->createUser('HR Manager', 'hr@example.com', 'super-admin');
        $superAdminProfile = Employee::create([
            'employee_no' => 'EMP-ALL-004',
            'first_name' => 'HR',
            'last_name' => 'Manager',
            'email' => $hr->email,
        ]);
        $hr->update(['employee_id' => $superAdminProfile->id]);
        $employee = $this->createUser('Jordan Employee', 'jordan@example.com', 'employee');
        $employeeProfile = Employee::create([
            'employee_no' => 'EMP-ALL-001',
            'first_name' => 'Jordan',
            'last_name' => 'Employee',
            'email' => $employee->email,
        ]);
        $employee->update(['employee_id' => $employeeProfile->id]);

        $intern = $this->createUser('Taylor Intern', 'taylor@example.com', 'employee');
        Intern::create([
            'intern_no' => 'INT-ALL-001',
            'intern_name' => 'Taylor Intern',
            'email' => $intern->email,
            'internship_status' => 'Active',
            'user_id' => $intern->id,
        ]);

        $hrWithEmployeeProfile = $this->createUser('HR With Profile', 'hr-profile@example.com', 'hr-manager');
        $hrProfile = Employee::create([
            'employee_no' => 'EMP-ALL-002',
            'first_name' => 'HR',
            'last_name' => 'Profile',
            'email' => $hrWithEmployeeProfile->email,
        ]);
        $hrWithEmployeeProfile->update(['employee_id' => $hrProfile->id]);

        $inactive = $this->createUser('Inactive Employee', 'inactive@example.com', 'employee');
        $inactiveProfile = Employee::create([
            'employee_no' => 'EMP-ALL-003',
            'first_name' => 'Inactive',
            'last_name' => 'Employee',
            'email' => $inactive->email,
        ]);
        $inactive->update(['employee_id' => $inactiveProfile->id, 'status' => 'Inactive']);

        $this->actingAs($hr)->post(route('admin.contracts.store'), [
            'title' => 'Return for review',
            'file' => UploadedFile::fake()->create('agreement.pdf', 12, 'application/pdf'),
            'recipient_type' => 'all',
            'response_mode' => 'requires_return',
        ])->assertRedirect()
            ->assertSessionHas('status', 'Contract uploaded and sent to 2 recipients.');

        $contract = Contract::with('recipients')->firstOrFail();
        $this->assertSame('requires_return', $contract->response_mode);
        $this->assertEqualsCanonicalizing(
            [$employee->id, $intern->id],
            $contract->recipients->pluck('user_id')->all(),
        );
        $this->assertDatabaseMissing('contract_recipients', [
            'contract_id' => $contract->id,
            'user_id' => $hrWithEmployeeProfile->id,
        ]);
        $this->assertDatabaseMissing('contract_recipients', [
            'contract_id' => $contract->id,
            'user_id' => $inactive->id,
        ]);
        $this->actingAs($hr)->get(route('admin.contracts'))
            ->assertOk()
            ->assertSee('data-contract-response-mode="requires_return"', false)
            ->assertSee('personal-contracts-modal', false)
            ->assertSee('data-personal-contracts-open aria-haspopup="dialog"', false)
            ->assertSee('data-contract-delete-url="'.route('admin.contracts.destroy', $contract).'"', false)
            ->assertSee('data-recipient-removal-url="'.route('admin.contracts.recipients.destroy', [$contract, $contract->recipients->first()]).'"', false)
            ->assertSee('1 employee action');
    }

    public function test_personal_contract_progress_counts_completed_contracts_and_shows_all_status_colors(): void
    {
        $hr = $this->createUser('HR Manager', 'hr@example.com', 'super-admin');
        $recipient = $this->createUser('Jamie Rivera', 'jamie@example.com', 'employee');
        $addContract = function (string $title, string $responseMode, string $status, bool $opened) use ($hr, $recipient): void {
            $contract = Contract::create([
                'title' => $title,
                'original_filename' => $title.'.pdf',
                'storage_path' => 'contracts/'.str()->slug($title).'.pdf',
                'mime_type' => 'application/pdf',
                'file_size' => 1024,
                'recipient_type' => 'individual',
                'created_by' => $hr->id,
                'sent_at' => now(),
                'response_mode' => $responseMode,
            ]);
            $contract->recipients()->create([
                'user_id' => $recipient->id,
                'status' => $status,
                'opened_at' => $opened ? now() : null,
            ]);
        };

        foreach (range(1, 3) as $number) {
            $addContract('Completed final copy '.$number, 'as_is', 'Opened', true);
        }
        $addContract('Final copy waiting to be opened', 'as_is', 'Pending', false);
        $addContract('Submitted for review', 'requires_return', 'Submitted', true);

        $this->actingAs($hr)->get(route('admin.contracts'))
            ->assertOk()
            ->assertSee('aria-valuenow="60"', false)
            ->assertSee('--completed-progress: 60.00%', false)
            ->assertSee('--employee-action-progress: 20.00%', false)
            ->assertSee('--hr-review-progress: 20.00%', false)
            ->assertSee('60%', false)
            ->assertSee('4 opened')
            ->assertSee('3 complete')
            ->assertSee('1 employee action')
            ->assertSee('1 HR / revision');
    }

    public function test_hr_can_remove_contract_access_for_one_recipient_without_affecting_others(): void
    {
        $hr = $this->createUser('HR Manager', 'hr@example.com', 'super-admin');
        $recipient = $this->createUser('Jamie Rivera', 'jamie@example.com', 'employee');
        $otherRecipient = $this->createUser('Taylor Park', 'taylor@example.com', 'employee');
        $contract = Contract::create([
            'title' => 'Employment agreement',
            'original_filename' => 'employment-agreement.pdf',
            'storage_path' => 'contracts/employment-agreement.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1024,
            'recipient_type' => 'individual',
            'created_by' => $hr->id,
            'sent_at' => now(),
            'response_mode' => 'requires_return',
        ]);
        $recipientAssignment = $contract->recipients()->create([
            'user_id' => $recipient->id,
            'status' => 'Submitted',
            'returned_storage_path' => 'contracts/responses/jamie.pdf',
        ]);
        $otherAssignment = $contract->recipients()->create(['user_id' => $otherRecipient->id]);
        Storage::disk('local')->put('contracts/responses/jamie.pdf', 'submitted file');

        $otherContract = Contract::create([
            'title' => 'Other agreement',
            'original_filename' => 'other-agreement.pdf',
            'storage_path' => 'contracts/other-agreement.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1024,
            'recipient_type' => 'individual',
            'created_by' => $hr->id,
            'sent_at' => now(),
            'response_mode' => 'as_is',
        ]);
        $otherContractAssignment = $otherContract->recipients()->create(['user_id' => $otherRecipient->id]);

        $this->actingAs($recipient)
            ->delete(route('admin.contracts.recipients.destroy', [$contract, $recipientAssignment]))
            ->assertForbidden();

        $this->actingAs($hr)
            ->delete(route('admin.contracts.recipients.destroy', [$contract, $otherContractAssignment]))
            ->assertNotFound();

        $this->actingAs($hr)
            ->delete(route('admin.contracts.recipients.destroy', [$contract, $recipientAssignment]))
            ->assertRedirect()
            ->assertSessionHas('status', 'Contract access removed for Jamie Rivera.');

        $this->assertDatabaseHas('contracts', ['id' => $contract->id]);
        $this->assertDatabaseMissing('contract_recipients', ['id' => $recipientAssignment->id]);
        $this->assertDatabaseHas('contract_recipients', ['id' => $otherAssignment->id]);
        $this->assertDatabaseHas('contract_recipients', ['id' => $otherContractAssignment->id]);
        Storage::disk('local')->assertMissing('contracts/responses/jamie.pdf');
        $this->assertDatabaseHas('audit_logs', [
            'event_key' => 'contract.recipient_access_removed',
            'entity_type' => 'contract',
            'entity_id' => (string) $contract->id,
        ]);
    }

    public function test_returned_contract_can_be_revised_and_approved_for_one_recipient_only(): void
    {
        $department = Department::where('department_name', 'Chamber Services')->firstOrFail();
        $hr = $this->createUser('HR Manager', 'hr@example.com', 'super-admin');
        $recipient = $this->createUser('Jamie Rivera', 'jamie@example.com', 'employee', $department->id);
        $otherRecipient = $this->createUser('Taylor Park', 'taylor@example.com', 'employee', $department->id);

        $this->actingAs($hr)->post(route('admin.contracts.store'), [
            'title' => 'Employment agreement',
            'file' => UploadedFile::fake()->create('original.pdf', 12, 'application/pdf'),
            'recipient_type' => 'individual',
            'recipient_ids' => [$recipient->id, $otherRecipient->id],
            'response_mode' => 'requires_return',
        ])->assertRedirect();
        $contract = Contract::with('recipients')->firstOrFail();
        $recipientRecord = $contract->recipients->firstWhere('user_id', $recipient->id);
        $this->actingAs($recipient)->get(route('admin.contracts'))
            ->assertOk()
            ->assertSee('Action needed')
            ->assertSee('Send to HR for review');

        $this->actingAs($recipient)->post(route('admin.contracts.response.submit', $contract), [
            'file' => UploadedFile::fake()->create('first-draft.pdf', 8, 'application/pdf'),
        ])->assertRedirect();
        $firstDraftPath = $recipientRecord->fresh()->returned_storage_path;
        Storage::disk('local')->assertExists($firstDraftPath);
        $this->assertSame('Submitted', $recipientRecord->fresh()->status);
        $this->actingAs($hr)->get(route('admin.contracts.response.download', [$contract, $recipientRecord]))
            ->assertDownload('first-draft.pdf');
        $this->actingAs($otherRecipient)->get(route('admin.contracts.response.download', [$contract, $recipientRecord]))
            ->assertForbidden();
        $previewResponse = $this->actingAs($hr)->get(route('admin.contracts.response.preview', [$contract, $recipientRecord]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('inline', $previewResponse->headers->get('content-disposition'));
        $this->assertStringContainsString('first-draft.pdf', $previewResponse->headers->get('content-disposition'));
        $this->actingAs($otherRecipient)->get(route('admin.contracts.response.preview', [$contract, $recipientRecord]))
            ->assertForbidden();
        $this->actingAs($recipient)->get(route('admin.contracts.preview', [$contract, 'track_open' => 1]))
            ->assertOk();
        $this->assertSame('Submitted', $recipientRecord->fresh()->status);
        $this->actingAs($hr)->get(route('admin.contracts'))
            ->assertOk()
            ->assertSee('View submitted file')
            ->assertSee('Open the version they sent to HR')
            ->assertSee('1 HR / revision')
            ->assertSee('Approve')
            ->assertSee('Request revision');

        $this->actingAs($hr)->post(route('admin.contracts.response.changes', [$contract, $recipientRecord]), [
            'feedback' => 'Please correct the start date.',
        ])->assertRedirect();
        $this->assertSame('Changes Requested', $recipientRecord->fresh()->status);
        $this->assertSame('Please correct the start date.', $recipientRecord->fresh()->review_feedback);
        $this->actingAs($recipient)->get(route('admin.contracts'))
            ->assertOk()
            ->assertSee('Please correct the start date.')
            ->assertSee('Send updated file to HR');

        $this->actingAs($recipient)->post(route('admin.contracts.response.submit', $contract), [
            'file' => UploadedFile::fake()->create('revised-final.pdf', 9, 'application/pdf'),
        ])->assertRedirect();
        $revisedPath = $recipientRecord->fresh()->returned_storage_path;
        $this->assertNotSame($firstDraftPath, $revisedPath);
        Storage::disk('local')->assertMissing($firstDraftPath);
        Storage::disk('local')->assertExists($revisedPath);
        $this->assertNull($recipientRecord->fresh()->review_feedback);

        $this->actingAs($hr)->post(route('admin.contracts.response.approve', [$contract, $recipientRecord]))
            ->assertRedirect();
        $this->assertSame('Approved', $recipientRecord->fresh()->status);
        $this->actingAs($recipient)->get(route('admin.contracts'))
            ->assertOk()
            ->assertSee('Approved')
            ->assertSee('Your submitted version is approved');
        $this->actingAs($recipient)->get(route('admin.contracts.download', $contract))
            ->assertDownload('revised-final.pdf');
        $this->actingAs($otherRecipient)->get(route('admin.contracts.download', $contract))
            ->assertDownload('original.pdf');
    }

    public function test_pdf_conversion_sanitizer_preserves_large_table_spans(): void
    {
        $html = app(ContractDocumentService::class)->sanitizeHtml(
            '<table><tbody><tr><th colspan="11" rowspan="13">Merged section</th></tr>'
            .'<tr class="converted-pdf-separator-row"><td>Separator</td></tr></tbody></table>',
        );

        $this->assertStringContainsString('colspan="11"', $html);
        $this->assertStringContainsString('rowspan="13"', $html);
        $this->assertStringContainsString('converted-pdf-separator-row', $html);
    }

    public function test_converted_pdf_header_layout_preserves_column_widths_without_preview_borders(): void
    {
        $service = new ContractDocumentService;
        $html = '<div class="converted-pdf-page" style="width:612pt;min-height:792pt">'
            .'<table class="converted-pdf-layout" style="width:100%;margin-left:0%"><colgroup>'
            .'<col style="width:10%"><col style="width:55%"><col style="width:35%">'
            .'</colgroup><tbody><tr><td></td><td><p class="converted-pdf-text">Logo</p></td>'
            .'<td><p class="converted-pdf-text">Header label</p></td></tr></tbody></table></div>';
        $method = new \ReflectionMethod(ContractDocumentService::class, 'applyConvertedPdfTableColumnWidths');
        $method->setAccessible(true);
        $pdfHtml = $method->invoke($service, $html);

        $document = new \DOMDocument;
        $this->assertTrue($document->loadHTML($pdfHtml));
        $widthCells = (new \DOMXPath($document))->query(
            '//table[@class="converted-pdf-layout"]/tbody/tr[1]/td',
        );
        $this->assertSame(3, $widthCells->length);
        $widths = [];
        foreach ($widthCells as $cell) {
            preg_match('/(?:^|;)\s*width:([0-9.]+)%/', $cell->getAttribute('style'), $match);
            $widths[] = $match[1] ?? null;
        }
        $this->assertSame(['10', '55', '35'], $widths);

        $preview = $service->renderHtmlPreview($html);
        $this->assertStringContainsString('.converted-pdf-layout td{border:0;padding:0;vertical-align:top}', $preview);
        $this->assertStringContainsString('.converted-pdf-layout .converted-pdf-text{margin:0;white-space:nowrap}', $preview);
    }

    public function test_pdf_export_converts_legacy_png_images_when_gd_is_unavailable(): void
    {
        if (extension_loaded('gd')) {
            $this->markTestSkipped('This regression applies only when PHP GD is unavailable.');
        }

        $html = '<img src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/l3sAAAAASUVORK5CYII=" alt="Header">';
        $pdf = app(ContractDocumentService::class)->renderPdf($html);

        $this->assertStringStartsWith('%PDF-', $pdf);
    }

    public function test_word_export_preserves_colspan_and_rowspan(): void
    {
        $html = '<table style="width:75%;margin-left:20%"><colgroup>'
            .'<col style="width:25%"><col style="width:25%"><col style="width:50%">'
            .'</colgroup><tbody>'
            .'<tr style="height:12pt"><td rowspan="2" colspan="2">Merged</td><td>☐</td></tr>'
            .'<tr><td>Below</td></tr>'
            .'</tbody></table>';

        $docx = app(ContractDocumentService::class)->renderDocx($html);
        $temporaryPath = tempnam(sys_get_temp_dir(), 'contract-docx-test-');
        file_put_contents($temporaryPath, $docx);

        $archive = new \ZipArchive();
        $this->assertTrue($archive->open($temporaryPath) === true);
        $documentXml = $archive->getFromName('word/document.xml');
        $archive->close();
        @unlink($temporaryPath);

        $this->assertIsString($documentXml);
        $this->assertStringContainsString('<w:gridSpan w:val="2"/>', $documentXml);
        $this->assertStringContainsString('<w:vMerge w:val="restart"/>', $documentXml);
        $this->assertStringContainsString('w:type="dxa"', $documentXml);
        $this->assertStringContainsString('<w:tblW w:w="6750" w:type="dxa"/>', $documentXml);
        $this->assertStringContainsString('<w:tblInd w:w="941" w:type="dxa"/>', $documentXml);
        $this->assertStringContainsString('<w:tcW w:w="3374" w:type="dxa"/><w:gridSpan w:val="2"/>', $documentXml);
        $this->assertStringContainsString('<w:pgSz w:w="11906" w:h="16838"/>', $documentXml);
        $this->assertStringContainsString('<w:trHeight w:val="240" w:hRule="atLeast"/>', $documentXml);
        $this->assertStringContainsString("\u{2610}", $documentXml);
        $this->assertStringContainsString('<w:jc w:val="center"/>', $documentXml);
        $this->assertStringContainsString(
            '<w:rFonts w:ascii="Segoe UI Symbol" w:hAnsi="Segoe UI Symbol"/>',
            $documentXml,
        );
        $this->assertGreaterThanOrEqual(
            2,
            substr_count($documentXml, '<w:vMerge'),
        );
    }

    public function test_word_export_preserves_pdf_page_tables_headers_and_page_breaks(): void
    {
        $header = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/l3sAAAAASUVORK5CYII=';
        $html = '<div class="converted-pdf-page" style="width:612pt;min-height:792pt">'
            .'<img class="converted-pdf-header" src="data:image/png;base64,'.$header.'" alt="PDF header" style="width:612pt">'
            .'<p class="converted-pdf-spacer" style="margin-top:30pt"></p>'
            .'<p class="converted-pdf-text" style="margin-left:10%;width:80%">Page one</p>'
            .'<p class="converted-pdf-text"><img class="converted-pdf-image" src="data:image/png;base64,'.$header.'" alt="Signature" style="width:40pt"></p>'
            .'<table style="width:80%;margin-left:10%"><tbody><tr><td>Imported table</td></tr></tbody></table></div>'
            .'<div class="converted-pdf-page-break"></div>'
            .'<div class="converted-pdf-page"><p>Page two</p></div>';

        $service = app(ContractDocumentService::class);
        $html = $service->sanitizeHtml($html);
        $docx = $service->renderDocx($html);
        $temporaryPath = tempnam(sys_get_temp_dir(), 'contract-docx-test-');
        $this->assertNotFalse($temporaryPath);
        try {
            $this->assertNotFalse(file_put_contents($temporaryPath, $docx));
            $archive = new \ZipArchive();
            $this->assertTrue($archive->open($temporaryPath) === true);
            $documentXml = $archive->getFromName('word/document.xml');
            $relationships = $archive->getFromName('word/_rels/document.xml.rels');
            $contentTypes = $archive->getFromName('[Content_Types].xml');
            $image = $archive->getFromName('word/media/image1.png');
            $archive->close();
        } finally {
            @unlink($temporaryPath);
        }

        $this->assertIsString($documentXml);
        $this->assertIsString($relationships);
        $this->assertIsString($contentTypes);
        $this->assertSame(base64_decode($header), $image);
        $this->assertStringContainsString('<w:tbl>', $documentXml);
        $this->assertStringContainsString('Imported table', $documentXml);
        $this->assertStringContainsString('<w:br w:type="page"/>', $documentXml);
        $this->assertStringContainsString('<pic:pic>', $documentXml);
        $this->assertStringContainsString('<w:pgSz w:w="12240" w:h="15840"/>', $documentXml);
        $this->assertStringContainsString('<w:pgMar w:top="0" w:right="0" w:bottom="0" w:left="0"', $documentXml);
        $this->assertStringContainsString('<w:ind w:left="1224" w:right="1224"/>', $documentXml);
        $this->assertStringContainsString('<w:tblW w:w="9792" w:type="dxa"/>', $documentXml);
        $this->assertStringContainsString('<w:tblInd w:w="1224" w:type="dxa"/>', $documentXml);
        $this->assertStringContainsString('<w:spacing w:before="600"', $documentXml);
        $this->assertStringContainsString('<wp:extent cx="7772400" cy="7772400"/>', $documentXml);
        $this->assertStringContainsString('<wp:extent cx="508000" cy="508000"/>', $documentXml);
        $this->assertStringContainsString('rIdContractImage1', $relationships);
        $this->assertSame(1, substr_count($contentTypes, 'Extension="png"'));
    }

    public function test_word_export_preserves_converted_pdf_table_typography_and_section_fills(): void
    {
        $html = '<table class="converted-pdf-table" style="width:100%"><tbody>'
            .'<tr class="converted-pdf-header-row" style="height:12pt"><th>STATUS</th><th>DESCRIPTION</th></tr>'
            .'<tr style="height:14pt"><td class="converted-pdf-section-cell">WORK EXPERIENCE</td><td></td></tr>'
            .'<tr style="height:12pt"><td class="converted-pdf-checkbox-cell">☐</td>'
            .'<td data-pdf-font-size="7.5" data-pdf-font-family="Arial">Example</td></tr>'
            .'</tbody></table>';
        $docx = app(ContractDocumentService::class)->renderDocx($html);
        $temporaryPath = tempnam(sys_get_temp_dir(), 'contract-docx-table-test-');
        $this->assertNotFalse($temporaryPath);
        try {
            $this->assertNotFalse(file_put_contents($temporaryPath, $docx));
            $archive = new \ZipArchive();
            $this->assertTrue($archive->open($temporaryPath) === true);
            $documentXml = $archive->getFromName('word/document.xml');
            $archive->close();
        } finally {
            @unlink($temporaryPath);
        }

        $this->assertIsString($documentXml);
        $this->assertStringContainsString('<w:sz w:val="12"/>', $documentXml);
        $this->assertStringContainsString('<w:sz w:val="15"/>', $documentXml);
        $this->assertStringContainsString('<w:sz w:val="18"/>', $documentXml);
        $this->assertStringContainsString('<w:rFonts w:ascii="Arial" w:hAnsi="Arial"/>', $documentXml);
        $this->assertStringContainsString('<w:vAlign w:val="center"/>', $documentXml);
        $this->assertStringNotContainsString('<w:shd w:fill="D3D3D3"/>', $documentXml);
        $this->assertStringContainsString('<w:shd w:fill="163666"/>', $documentXml);
        $this->assertStringContainsString('w:color="111111"', $documentXml);
        $this->assertStringContainsString('<w:trHeight w:val="240" w:hRule="atLeast"/>', $documentXml);
        $this->assertStringContainsString('<w:spacing w:before="0" w:after="0"/>', $documentXml);
        $this->assertStringContainsString('<w:tblCellMar><w:top w:w="20" w:type="dxa"/>', $documentXml);
        $this->assertStringNotContainsString('w:lineRule="exact"', $documentXml);
        $document = new \DOMDocument();
        $this->assertTrue($document->loadXML($documentXml));
        $xpath = new \DOMXPath($document);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
        $this->assertSame(0, $xpath->query('//w:rPr[count(w:rFonts) > 1]')->length);
    }

    public function test_converted_pdf_table_uses_extracted_font_size_and_family_in_editor_and_exports(): void
    {
        $service = new ContractDocumentService();
        $method = new \ReflectionMethod(ContractDocumentService::class, 'renderExtractedPdfTable');
        $method->setAccessible(true);
        $html = $method->invoke($service, [
            'bbox' => [50, 100, 560, 150],
            'columns' => [50, 300, 560],
            'rows' => [[
                [
                    'rect' => [50, 100, 300, 130],
                    'text' => 'Item Description',
                    'font_size' => 12.48,
                    'font_family' => 'Calibri',
                    'font_weight' => 'bold',
                ],
                [
                    'rect' => [300, 100, 560, 130],
                    'text' => 'Status',
                    'font_size' => 12.48,
                    'font_family' => 'Calibri',
                    'font_weight' => 'bold',
                ],
            ]],
        ], 612);
        $html = $service->sanitizeHtml($html);

        $this->assertSame(2, substr_count($html, 'font-size:12.48pt'));
        $this->assertSame(2, substr_count($html, 'font-family:calibri,helvetica'));
        $this->assertSame(2, substr_count($html, 'data-pdf-font-weight="bold"'));
        $this->assertStringContainsString('class="converted-pdf-header-row"', $html);
        $this->assertStringContainsString('<th class="converted-pdf-heading-cell"', $html);
        $preview = $service->renderHtmlPreview($html);
        $this->assertStringContainsString('font-size:10pt', $preview);
        $this->assertStringContainsString('font-family:calibri,helvetica', $preview);
        $this->assertStringContainsString('/Helvetica', $service->renderPdf($html));

        $docx = $service->renderDocx($html);
        $temporaryPath = tempnam(sys_get_temp_dir(), 'contract-docx-font-test-');
        $this->assertNotFalse($temporaryPath);
        try {
            $this->assertNotFalse(file_put_contents($temporaryPath, $docx));
            $archive = new \ZipArchive();
            $this->assertTrue($archive->open($temporaryPath) === true);
            $documentXml = $archive->getFromName('word/document.xml');
            $archive->close();
        } finally {
            @unlink($temporaryPath);
        }

        $this->assertIsString($documentXml);
        $this->assertSame(2, substr_count($documentXml, '<w:sz w:val="25"/>'));
        $this->assertSame(2, substr_count($documentXml, '<w:rFonts w:ascii="Calibri" w:hAnsi="Calibri"/>'));
        $this->assertSame(2, substr_count($documentXml, '<w:b/>'));
    }

    public function test_converted_pdf_responsibility_section_preserves_outer_box(): void
    {
        $service = new ContractDocumentService();
        $html = $service->sanitizeHtml(
            '<div class="converted-pdf-framed-section" '
            .'style="width:72.5%;margin-left:13.8%;min-height:375pt;'
            .'box-sizing:border-box;border:1pt solid #111;padding:4pt 5pt">'
            .'RESPONSIBILITY AND ACCOUNTABILITY:</div>',
        );

        $this->assertStringContainsString('converted-pdf-framed-section', $html);
        $this->assertMatchesRegularExpression('/border:1pt solid #111/', $html);
        $this->assertMatchesRegularExpression('/width:72\.5%/', $html);
        $this->assertMatchesRegularExpression('/margin-left:13\.8%/', $html);
    }

    public function test_pdf_table_rows_without_drawn_dividers_are_merged(): void
    {
        $service = new ContractDocumentService();
        $method = new \ReflectionMethod(ContractDocumentService::class, 'renderExtractedPdfTable');
        $method->setAccessible(true);
        $html = $method->invoke($service, [
            'bbox' => [50, 100, 560, 180],
            'columns' => [50, 200, 400, 560],
            'row_boundaries' => [100, 120, 180],
            'rows' => [
                [
                    ['rect' => [50, 100, 200, 120], 'text' => 'UNIT', 'font_weight' => 'bold'],
                    ['rect' => [200, 100, 400, 120], 'text' => 'ITEM DESCRIPTION', 'font_weight' => 'bold'],
                    ['rect' => [400, 100, 560, 120], 'text' => 'STATUS', 'font_weight' => 'bold'],
                ],
                [
                    ['rect' => [50, 120, 200, 140], 'text' => '1'],
                    ['rect' => [200, 120, 400, 140], 'text' => 'Laptop'],
                    ['rect' => [400, 120, 560, 140], 'text' => 'New'],
                ],
                [
                    ['rect' => [50, 140, 200, 160], 'text' => ''],
                    ['rect' => [200, 140, 400, 160], 'text' => '16GB memory'],
                    ['rect' => [400, 140, 560, 160], 'text' => ''],
                ],
                [
                    ['rect' => [50, 160, 200, 180], 'text' => ''],
                    ['rect' => [200, 160, 400, 180], 'text' => '1TB storage'],
                    ['rect' => [400, 160, 560, 180], 'text' => ''],
                ],
            ],
        ], 612);

        $this->assertSame(2, substr_count($html, '<tr'));
        $this->assertSame(1, substr_count($html, '>1</td>'));
        $this->assertSame(1, substr_count($html, '>New</td>'));
        $this->assertMatchesRegularExpression(
            '/Laptop<br\s*\/?>\s*16GB memory<br\s*\/?>\s*1TB storage/',
            $html,
        );
    }

    public function test_standalone_pdf_text_uses_source_font_size_and_extra_word_width(): void
    {
        $service = new ContractDocumentService();
        $method = new \ReflectionMethod(ContractDocumentService::class, 'structuredPdfToHtml');
        $method->setAccessible(true);
        $html = $method->invoke($service, [[
            'width' => 612,
            'height' => 792,
            'items' => [[
                'y' => 82.36,
                'x' => 476.02,
                'width' => 29.2,
                'height' => 11.64,
                'font_size' => 10,
                'font_family' => 'DejaVu Sans',
                'font_weight' => 'bold',
                'font_color' => 'ff0000',
                'text' => 'FORM',
            ]],
        ]]);
        $html = $service->sanitizeHtml($html);

        $this->assertStringContainsString('data-pdf-font-size="10.00"', $html);
        $this->assertStringContainsString('data-pdf-font-family="DejaVu Sans"', $html);
        $this->assertStringContainsString('font-size:10.00pt', $html);
        $this->assertStringContainsString('font-weight:bold', $html);
        $this->assertStringContainsString('color:#ff0000', $html);

        $docx = $service->renderDocx($html);
        $this->assertWordPdfTextLayout($docx);
        $this->assertWordDocumentContains($docx, '<w:b/>');
        $this->assertWordDocumentContains($docx, '<w:color w:val="FF0000"/>');

        $legacyHtml = preg_replace('/\s+data-pdf-font-(?:size|family)="[^"]*"/', '', $html);
        $this->assertIsString($legacyHtml);
        $this->assertWordPdfTextLayout($service->renderDocx($legacyHtml));
    }

    public function test_converted_pdf_keeps_signature_rule_and_source_text_styling(): void
    {
        $service = new ContractDocumentService();
        $method = new \ReflectionMethod(ContractDocumentService::class, 'structuredPdfToHtml');
        $method->setAccessible(true);
        $html = $method->invoke($service, [[
            'width' => 612,
            'height' => 792,
            'items' => [
                [
                    'y' => 50,
                    'x' => 450,
                    'width' => 90,
                    'height' => 12,
                    'font_size' => 9.96,
                    'font_family' => 'Arial',
                    'font_weight' => 'bold',
                    'font_color' => 'ff0000',
                    'text' => 'ANNEX E',
                ],
                [
                    'y' => 686,
                    'x' => 66,
                    'width' => 182,
                    'height' => 1,
                    'rule' => true,
                    'color' => '000000',
                ],
            ],
        ]]);
        $html = $service->sanitizeHtml($html);

        $this->assertStringContainsString('font-family:arial,helvetica', $html);
        $this->assertStringContainsString('font-weight:bold', $html);
        $this->assertStringContainsString('color:#ff0000', $html);
        $this->assertStringContainsString('class="converted-pdf-rule"', $html);

        $docx = $service->renderDocx($html);
        $this->assertWordDocumentContains($docx, '<w:pBdr><w:bottom w:val="single" w:sz="6" w:color="000000"/></w:pBdr>');
        $this->assertWordDocumentContains($docx, '<w:color w:val="FF0000"/>');
    }

    private function assertWordDocumentContains(string $docx, string $expected): void
    {
        $temporaryPath = tempnam(sys_get_temp_dir(), 'contract-docx-content-test-');
        $this->assertNotFalse($temporaryPath);
        try {
            $this->assertNotFalse(file_put_contents($temporaryPath, $docx));
            $archive = new \ZipArchive();
            $this->assertTrue($archive->open($temporaryPath) === true);
            $documentXml = $archive->getFromName('word/document.xml');
            $archive->close();
        } finally {
            @unlink($temporaryPath);
        }

        $this->assertIsString($documentXml);
        $this->assertStringContainsString($expected, $documentXml);
    }

    public function test_pdf_header_items_sharing_a_vertical_band_do_not_add_flow_spacing(): void
    {
        $service = new ContractDocumentService();
        $method = new \ReflectionMethod(ContractDocumentService::class, 'structuredPdfToHtml');
        $method->setAccessible(true);
        $html = $method->invoke($service, [[
            'width' => 612,
            'height' => 792,
            'items' => [
                [
                    'y' => 28.7, 'x' => 58.2, 'width' => 333.6, 'height' => 75.5,
                    'image' => 'aGVhZGVy',
                ],
                ['y' => 48.4, 'x' => 455.3, 'width' => 100, 'height' => 11.8, 'text' => 'ANNEX A'],
                ['y' => 75.54, 'x' => 428.2, 'width' => 100, 'height' => 11.8, 'text' => 'WELCOME LETTER'],
                ['y' => 90, 'x' => 428.2, 'width' => 18, 'height' => 11.8, 'text' => 'FOR'],
                ['y' => 90, 'x' => 455.3, 'width' => 10, 'height' => 11.8, 'text' => 'M'],
                ['y' => 158.6, 'x' => 79.2, 'width' => 130, 'height' => 13, 'text' => 'Recipient'],
            ],
        ]]);
        $html = $service->sanitizeHtml($html);

        $layoutPosition = strpos($html, 'converted-pdf-layout');
        $welcomePosition = strpos($html, 'WELCOME LETTER');
        $recipientPosition = strpos($html, 'Recipient');
        $this->assertNotFalse($layoutPosition);
        $this->assertNotFalse($welcomePosition);
        $this->assertNotFalse($recipientPosition);
        $this->assertLessThan($recipientPosition, $welcomePosition);
        $this->assertStringContainsString('margin-top:54.40pt', $html);

        $docx = $service->renderDocx($html);
        $temporaryPath = tempnam(sys_get_temp_dir(), 'contract-docx-layout-test-');
        $this->assertNotFalse($temporaryPath);
        try {
            $this->assertNotFalse(file_put_contents($temporaryPath, $docx));
            $archive = new \ZipArchive();
            $this->assertTrue($archive->open($temporaryPath) === true);
            $documentXml = $archive->getFromName('word/document.xml');
            $archive->close();
        } finally {
            @unlink($temporaryPath);
        }

        $this->assertIsString($documentXml);
        $this->assertStringContainsString('<w:tblBorders><w:top w:val="nil"/>', $documentXml);
        $this->assertStringContainsString('<w:spacing w:after="0"/>', $documentXml);
        $this->assertStringContainsString('WELCOME LETTER', $documentXml);
        $this->assertStringContainsString('Recipient', $documentXml);
        $this->assertStringContainsString('<w:gridSpan w:val="3"/>', $documentXml);
        $this->assertStringContainsString('<w:tcW w:w="4404" w:type="dxa"/>', $documentXml);
        $this->assertStringContainsString('<w:tab w:val="left" w:pos="728"/>', $documentXml);
        $this->assertStringContainsString('<w:tab w:val="left" w:pos="1270"/>', $documentXml);
        $this->assertStringContainsString('<w:spacing w:before="394" w:after="0"/>', $documentXml);
        $this->assertStringContainsString('<w:sz w:val="20"/>', $documentXml);
        $annexPosition = strpos($documentXml, 'ANNEX A');
        $welcomePosition = strpos($documentXml, 'WELCOME LETTER');
        $this->assertNotFalse($annexPosition);
        $this->assertNotFalse($welcomePosition);
        $this->assertLessThan($welcomePosition, $annexPosition);
        $this->assertContains('FORM', $this->wordParagraphTexts($documentXml));

        $legacyHtml = preg_replace('/\s+data-pdf-[a-z-]+="[^"]*"/', '', $html);
        $this->assertIsString($legacyHtml);
        $legacyDocx = $service->renderDocx($legacyHtml);
        $legacyPath = tempnam(sys_get_temp_dir(), 'contract-docx-legacy-header-test-');
        $this->assertNotFalse($legacyPath);
        try {
            $this->assertNotFalse(file_put_contents($legacyPath, $legacyDocx));
            $archive = new \ZipArchive();
            $this->assertTrue($archive->open($legacyPath) === true);
            $legacyXml = $archive->getFromName('word/document.xml');
            $archive->close();
        } finally {
            @unlink($legacyPath);
        }
        $this->assertIsString($legacyXml);
        $legacyAnnexPosition = strpos($legacyXml, 'ANNEX A');
        $legacyWelcomePosition = strpos($legacyXml, 'WELCOME LETTER');
        $this->assertNotFalse($legacyAnnexPosition);
        $this->assertNotFalse($legacyWelcomePosition);
        $this->assertLessThan($legacyWelcomePosition, $legacyAnnexPosition);
        $this->assertContains('FORM', $this->wordParagraphTexts($legacyXml));
    }

    private function wordParagraphTexts(string $documentXml): array
    {
        $document = new \DOMDocument();
        $this->assertTrue($document->loadXML($documentXml));
        $xpath = new \DOMXPath($document);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        return array_map(
            static fn (\DOMNode $paragraph): string => trim($paragraph->textContent),
            iterator_to_array($xpath->query('//w:p')),
        );
    }

    private function assertWordPdfTextLayout(string $docx): void
    {
        $temporaryPath = tempnam(sys_get_temp_dir(), 'contract-docx-pdf-text-test-');
        $this->assertNotFalse($temporaryPath);
        try {
            $this->assertNotFalse(file_put_contents($temporaryPath, $docx));
            $archive = new \ZipArchive();
            $this->assertTrue($archive->open($temporaryPath) === true);
            $documentXml = $archive->getFromName('word/document.xml');
            $archive->close();
        } finally {
            @unlink($temporaryPath);
        }

        $this->assertIsString($documentXml);
        $this->assertStringContainsString('<w:sz w:val="20"/>', $documentXml);
        $this->assertStringContainsString('<w:rFonts w:ascii="DejaVu Sans" w:hAnsi="DejaVu Sans"/>', $documentXml);
        $this->assertStringContainsString('w:ind w:left="9520" w:right="2036"', $documentXml);
    }

    public function test_hr_can_send_a_private_file_and_recipient_downloads_are_tracked_as_opened(): void
    {
        $department = Department::where('department_name', 'Chamber Services')->firstOrFail();
        $hr = $this->createUser('HR Manager', 'hr@example.com', 'super-admin');
        $recipient = $this->createUser('Jamie Rivera', 'jamie@example.com', 'employee', $department->id);
        $otherUser = $this->createUser('Taylor Park', 'taylor@example.com', 'employee', $department->id);

        $this->actingAs($hr)->post(route('admin.contracts.store'), [
            'title' => 'Employment agreement',
            'file' => UploadedFile::fake()->create('agreement.docx', 12, 'application/octet-stream'),
            'recipient_type' => 'individual',
            'recipient_ids' => [$recipient->id],
        ])->assertRedirect()
            ->assertSessionHas('status', 'Contract uploaded and sent to 1 recipient.');

        $contract = Contract::with('recipients')->firstOrFail();
        $this->assertDatabaseHas('contract_folders', [
            'user_id' => $recipient->id,
            'name' => 'Jamie Rivera',
        ]);
        Storage::disk('local')->assertExists($contract->storage_path);
        $this->assertSame('agreement.docx', $contract->original_filename);
        $this->assertSame('individual', $contract->recipient_type);
        $this->assertSame('Pending', $contract->recipients->firstOrFail()->status);
        $this->assertSame([$recipient->id], $contract->recipients->pluck('user_id')->all());
        $this->assertDatabaseHas('audit_logs', [
            'event_key' => 'contract.sent',
            'entity_type' => 'contract',
            'entity_id' => (string) $contract->id,
        ]);

        $this->actingAs($hr)->get(route('admin.contracts'))
            ->assertOk()
            ->assertSee('New Contract')
            ->assertSee('up to 35 MB')
            ->assertSee('Search employees by name, email, or department')
            ->assertSee('Jamie Rivera')
            ->assertSee('data-personal-folder-filter="'.$recipient->id.'"', false)
            ->assertSee('data-personal-contracts-open', false)
            ->assertSee('0 opened')
            ->assertSee('1 not opened')
            ->assertSee('data-recipient-user-ids="'.$recipient->id.'"', false)
            ->assertSee('data-contract-response-mode="as_is"', false)
            ->assertSee('Edit')
            ->assertSee('Open contract')
            ->assertSee('personal-contracts-modal', false)
            ->assertSee('personal-contracts-list', false)
            ->assertSee('PERSONNEL FILE')
            ->assertSee('personal-contracts-summary', false)
            ->assertSee('Search personnel file')
            ->assertSee('data-personal-contract-filter="complete"', false)
            ->assertSee('contract-details-modal', false)
            ->assertSee('data-contract-details-preview', false)
            ->assertSee('data-contract-details-preview-link', false)
            ->assertSee('contract-details-layout', false)
            ->assertSee('value="'.$recipient->id.'"', false)
            ->assertSee('Notifications')
            ->assertSee('Profile')
            ->assertSee('HR Manager')
            ->assertSee('Log out')
            ->assertSee('Employment agreement')
            ->assertDontSee('Mark received');
        $this->actingAs($recipient)->get(route('admin.contracts'))
            ->assertOk()
            ->assertSee('Employment agreement')
            ->assertSee('agreement.docx')
            ->assertSee('Personal folder: Jamie Rivera')
            ->assertSee('Not opened');
        $this->actingAs($recipient)->get(route('admin.contracts.download', $contract))
            ->assertDownload('agreement.docx');
        $this->assertDatabaseHas('contract_recipients', [
            'contract_id' => $contract->id,
            'user_id' => $recipient->id,
            'status' => 'Opened',
        ]);
        $openedAt = $contract->recipients()->firstOrFail()->fresh()->opened_at;
        $this->assertInstanceOf(\DateTimeInterface::class, $openedAt);
        $this->actingAs($hr)->get(route('admin.contracts'))
            ->assertOk()
            ->assertSee('1 opened')
            ->assertSee('0 not opened')
            ->assertSee('data-recipient-status-user="'.$recipient->id.'"', false)
            ->assertSee('Opened');
        $this->actingAs($otherUser)->get(route('admin.contracts.download', $contract))->assertForbidden();
        $this->actingAs($otherUser)->get(route('admin.contracts.preview', $contract))->assertForbidden();
        $this->actingAs($hr)->get(route('admin.contracts.preview', $contract))->assertStatus(415);
        $this->assertDatabaseHas('audit_logs', [
            'event_key' => 'contract.opened',
            'entity_id' => (string) $contract->id,
        ]);
    }

    public function test_only_an_explicit_preview_marks_a_contract_opened(): void
    {
        $department = Department::where('department_name', 'Chamber Services')->firstOrFail();
        $hr = $this->createUser('HR Manager', 'hr@example.com', 'super-admin');
        $recipient = $this->createUser('Jamie Rivera', 'jamie@example.com', 'employee', $department->id);

        $this->actingAs($hr)->post(route('admin.contracts.store'), [
            'title' => 'Preview tracking agreement',
            'file' => UploadedFile::fake()->create('agreement.pdf', 12, 'application/pdf'),
            'recipient_type' => 'individual',
            'recipient_ids' => [$recipient->id],
        ])->assertRedirect();
        $contract = Contract::with('recipients')->firstOrFail();

        $this->actingAs($recipient)->get(route('admin.contracts.preview', $contract))
            ->assertOk();
        $this->assertSame('Pending', $contract->recipients()->firstOrFail()->fresh()->status);
        $this->assertNull($contract->recipients()->firstOrFail()->fresh()->opened_at);

        $this->actingAs($recipient)->get(route('admin.contracts.preview', [$contract, 'track_open' => 1]))
            ->assertOk();
        $openedAt = $contract->recipients()->firstOrFail()->fresh()->opened_at;
        $this->assertSame('Opened', $contract->recipients()->firstOrFail()->fresh()->status);
        $this->assertNotNull($openedAt);

        $this->travel(1)->seconds();
        $this->actingAs($recipient)->get(route('admin.contracts.preview', [$contract, 'track_open' => 1]))
            ->assertOk();
        $this->assertEquals($openedAt, $contract->recipients()->firstOrFail()->fresh()->opened_at);
    }

    public function test_opening_employee_contract_details_marks_a_non_previewable_file_as_opened(): void
    {
        $department = Department::where('department_name', 'Chamber Services')->firstOrFail();
        $hr = $this->createUser('HR Manager', 'hr@example.com', 'super-admin');
        $recipient = $this->createUser('Jamie Rivera', 'jamie@example.com', 'employee', $department->id);
        $otherUser = $this->createUser('Taylor Park', 'taylor@example.com', 'employee', $department->id);

        $this->actingAs($hr)->post(route('admin.contracts.store'), [
            'title' => 'Non-previewable agreement',
            'file' => UploadedFile::fake()->create('agreement.docx', 12, 'application/octet-stream'),
            'recipient_type' => 'individual',
            'recipient_ids' => [$recipient->id],
        ])->assertRedirect();
        $contract = Contract::with('recipients')->firstOrFail();
        $recipientRecord = $contract->recipients->firstOrFail();

        $this->actingAs($recipient)->get(route('admin.contracts'))
            ->assertOk()
            ->assertSee('data-employee-open-url="'.route('admin.contracts.opened', $contract).'"', false);
        $this->actingAs($otherUser)->post(route('admin.contracts.opened', $contract))
            ->assertForbidden();

        $this->actingAs($recipient)->post(route('admin.contracts.opened', $contract))
            ->assertOk()
            ->assertJson([
                'status_label' => 'Opened',
                'status_class' => 'opened',
            ])
            ->assertJsonStructure(['opened_at', 'status_class', 'status_label']);
        $this->assertSame('Opened', $recipientRecord->fresh()->status);
        $this->assertNotNull($recipientRecord->fresh()->opened_at);
        $this->assertDatabaseHas('audit_logs', [
            'event_key' => 'contract.opened',
            'entity_id' => (string) $contract->id,
            'details->source' => 'details',
        ]);
    }

    public function test_department_contracts_are_assigned_to_active_users_in_that_department_only(): void
    {
        $department = Department::where('department_name', 'Dual Training')->firstOrFail();
        $otherDepartment = Department::where('department_name', 'Government Affairs')->firstOrFail();
        $hr = $this->createUser('HR Manager', 'hr@example.com', 'super-admin');
        $firstRecipient = $this->createUser('DT User 1', 'dt1@example.com', 'employee', $department->id);
        $secondRecipient = $this->createUser('DT User 2', 'dt2@example.com', 'employee', $department->id);
        $internUser = $this->createUser('DT Intern', 'dt-intern@example.com', 'employee');
        Intern::create([
            'intern_no' => 'DT-INT-001',
            'intern_name' => 'DT Intern',
            'email' => 'dt-intern@example.com',
            'department_id' => $department->id,
            'internship_start_date' => now()->toDateString(),
            'internship_status' => 'Active',
            'user_id' => $internUser->id,
        ]);
        $outsideRecipient = $this->createUser('GA User', 'ga@example.com', 'employee', $otherDepartment->id);

        $this->actingAs($hr)->post(route('admin.contracts.store'), [
            'title' => 'Department policy',
            'file' => UploadedFile::fake()->create('policy.bin', 4, 'application/octet-stream'),
            'recipient_type' => 'department',
            'department_id' => $department->id,
        ])->assertRedirect()
            ->assertSessionHas('status', 'Contract uploaded and sent to 3 recipients.');

        $contract = Contract::with('recipients')->firstOrFail();
        $this->assertSame('department', $contract->recipient_type);
        $this->assertSame($department->id, $contract->department_id);
        $this->assertEqualsCanonicalizing(
            [$firstRecipient->id, $secondRecipient->id, $internUser->id],
            $contract->recipients->pluck('user_id')->all(),
        );
        $this->assertDatabaseHas('contract_folders', ['user_id' => $firstRecipient->id]);
        $this->assertDatabaseHas('contract_folders', ['user_id' => $secondRecipient->id]);
        $this->assertDatabaseHas('contract_folders', ['user_id' => $internUser->id]);
        foreach ([$firstRecipient, $secondRecipient, $internUser] as $recipient) {
            $this->actingAs($recipient)->get(route('admin.contracts'))
                ->assertOk()
                ->assertSee('Department policy')
                ->assertSee('Personal folder: '.$recipient->name);
        }
        $this->assertDatabaseMissing('contract_recipients', [
            'contract_id' => $contract->id,
            'user_id' => $outsideRecipient->id,
        ]);
    }

    public function test_hr_folders_are_shared_and_contracts_can_be_filed_or_unfiled(): void
    {
        $department = Department::where('department_name', 'Chamber Services')->firstOrFail();
        $hr = $this->createUser('HR Manager', 'hr@example.com', 'super-admin');
        $anotherHrManager = $this->createUser('Another HR Manager', 'hr2@example.com', 'super-admin');
        $recipient = $this->createUser('Jamie Rivera', 'jamie@example.com', 'employee', $department->id);

        $this->actingAs($hr)->post(route('admin.contracts.folders.store'), [
            'name' => '2026 Agreements',
        ])->assertRedirect()
            ->assertSessionHas('status', 'Folder created successfully.');

        $folder = ContractFolder::where('name', '2026 Agreements')->firstOrFail();
        $this->assertSame($hr->id, $folder->created_by);

        $this->actingAs($hr)->post(route('admin.contracts.store'), [
            'title' => 'Employment agreement',
            'file' => UploadedFile::fake()->create('agreement.docx', 12, 'application/octet-stream'),
            'recipient_type' => 'individual',
            'recipient_ids' => [$recipient->id],
            'folder_id' => $folder->id,
        ])->assertRedirect();

        $contract = Contract::with('folder')->firstOrFail();
        $this->assertSame($folder->id, $contract->folder_id);
        $this->assertSame('2026 Agreements', $contract->folder->name);

        Contract::create([
            'title' => 'Another HR agreement',
            'original_filename' => 'another-agreement.docx',
            'storage_path' => 'contracts/another-agreement.docx',
            'mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'file_size' => 100,
            'recipient_type' => 'individual',
            'created_by' => $anotherHrManager->id,
            'sent_at' => now(),
        ]);

        $this->actingAs($hr)->get(route('admin.contracts'))
            ->assertOk()
            ->assertSee('My created contracts')
            ->assertSee('data-contract-folder-filter="created-by-me"', false)
            ->assertSee('data-contract-created-by="'.$hr->id.'"', false)
            ->assertSee('data-contract-created-by="'.$anotherHrManager->id.'"', false);

        $this->actingAs($anotherHrManager)->get(route('admin.contracts'))
            ->assertOk()
            ->assertSee('2026 Agreements')
            ->assertSee('data-contract-folder-filter="'.$folder->id.'"', false);
        $this->actingAs($recipient)->get(route('admin.contracts'))
            ->assertOk()
            ->assertSee('Employment agreement')
            ->assertDontSee('2026 Agreements');
        $this->actingAs($recipient)->post(route('admin.contracts.folders.store'), [
            'name' => 'Private folder',
        ])->assertForbidden();

        $this->actingAs($hr)->put(route('admin.contracts.update', $contract), [
            'title' => 'Employment agreement',
            'recipient_type' => 'individual',
            'recipient_ids' => [$recipient->id],
            'folder_id' => '',
        ])->assertRedirect();

        $this->assertNull($contract->fresh()->folder_id);
    }

    public function test_hr_created_employee_accounts_get_a_personal_contract_folder(): void
    {
        $hr = $this->createUser('HR Manager', 'hr@example.com', 'super-admin');
        $employeeRole = Role::where('slug', 'employee')->firstOrFail();

        $this->actingAs($hr)->post(route('admin.users.store'), [
            'name' => 'Maddie Perez',
            'email' => 'maddie@example.com',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'role_id' => $employeeRole->id,
            'status' => 'Active',
        ])->assertRedirect()
            ->assertSessionHas('status', 'User account created.');

        $maddie = User::where('email', 'maddie@example.com')->firstOrFail();
        $this->assertDatabaseHas('contract_folders', [
            'user_id' => $maddie->id,
            'name' => 'Maddie Perez',
        ]);
    }

    public function test_hr_can_convert_an_uploaded_docx_into_the_contract_editor(): void
    {
        $department = Department::where('department_name', 'Chamber Services')->firstOrFail();
        $hr = $this->createUser('HR Manager', 'hr@example.com', 'super-admin');
        $recipient = $this->createUser('Jamie Rivera', 'jamie@example.com', 'employee', $department->id);

        $temporaryPath = tempnam(sys_get_temp_dir(), 'contract-test-docx-');
        $archive = new \ZipArchive();
        $archive->open($temporaryPath, \ZipArchive::OVERWRITE);
        $archive->addFromString('word/document.xml',
            '<?xml version="1.0" encoding="UTF-8"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            .'<w:body>'
            .'<w:p><w:r><w:t>Editable uploaded agreement</w:t></w:r></w:p>'
            .'<w:tbl><w:tr><w:tc><w:p><w:r><w:t>Status</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>Description</w:t></w:r></w:p></w:tc></w:tr>'
            .'<w:tr><w:tc><w:p><w:r><w:t>Pending</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>Complete onboarding</w:t></w:r></w:p></w:tc></w:tr></w:tbl>'
            .'</w:body>'
            .'</w:document>'
        );
        $archive->close();
        $contents = file_get_contents($temporaryPath);
        @unlink($temporaryPath);

        Storage::disk('local')->put('contracts/uploaded-agreement.docx', $contents);
        $contract = Contract::create([
            'title' => 'Uploaded agreement',
            'original_filename' => 'uploaded-agreement.docx',
            'storage_path' => 'contracts/uploaded-agreement.docx',
            'mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'file_size' => strlen($contents),
            'recipient_type' => 'individual',
            'department_id' => null,
            'created_by' => $hr->id,
            'sent_at' => now(),
        ]);
        $contract->recipients()->create([
            'user_id' => $recipient->id,
            'status' => 'Received',
            'received_at' => now(),
        ]);

        $this->actingAs($hr)->post(route('admin.contracts.convert-editor', $contract))
            ->assertRedirect()
            ->assertSessionHas('status');

        $contract->refresh();
        $this->assertNotNull($contract->content_html);
        $this->assertStringContainsString('Editable uploaded agreement', $contract->content_html);
        $this->assertStringContainsString('<table>', $contract->content_html);
        $this->assertStringContainsString('Complete onboarding', $contract->content_html);
        $this->assertSame('text/html', $contract->mime_type);
        $this->assertSame('Pending', $contract->recipients()->firstOrFail()->status);
    }

    public function test_hr_can_convert_an_uploaded_pdf_into_layout_tables(): void
    {
        $department = Department::where('department_name', 'Chamber Services')->firstOrFail();
        $hr = $this->createUser('HR Manager', 'hr@example.com', 'super-admin');
        $recipient = $this->createUser('Jamie Rivera', 'jamie@example.com', 'employee', $department->id);
        $pdfPath = base_path('storage/app/private/contracts/mj00q3DsIoQGAXXjNO1cNwaXorqB5VTurXVArFRR.pdf');

        if (! is_file($pdfPath)) {
            $this->markTestSkipped('The sample PDF is not available in this test environment.');
        }

        $contents = file_get_contents($pdfPath);
        Storage::disk('local')->put('contracts/layout-sample.pdf', $contents);
        $contract = Contract::create([
            'title' => 'Layout sample',
            'original_filename' => 'layout-sample.pdf',
            'storage_path' => 'contracts/layout-sample.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => strlen($contents),
            'recipient_type' => 'individual',
            'department_id' => null,
            'created_by' => $hr->id,
            'sent_at' => now(),
        ]);
        $contract->recipients()->create([
            'user_id' => $recipient->id,
            'status' => 'Pending',
        ]);

        $this->actingAs($hr)->post(route('admin.contracts.convert-editor', $contract))
            ->assertRedirect();

        $contract->refresh();
        $this->assertNotNull($contract->content_html);
        $this->assertStringContainsString('<table class="converted-pdf-table"', $contract->content_html);
        $this->assertStringContainsString('converted-pdf-image', $contract->content_html);
        $this->assertStringContainsString('src="data:image/jpeg;base64,', $contract->content_html);
        $this->assertStringContainsString('rowspan=', $contract->content_html);
        $this->assertStringContainsString('colspan="6"', $contract->content_html);
        $this->assertStringContainsString(
            '<tr class="converted-pdf-section-row"><th class="converted-pdf-section-cell" colspan="6">',
            $contract->content_html,
        );
        $this->assertMatchesRegularExpression(
            '/class="converted-pdf-page" style="width:[0-9.]+pt;min-height:[0-9.]+pt"/',
            $contract->content_html,
        );
        $this->assertStringContainsString('STATUS', $contract->content_html);
        $this->assertStringContainsString('DESCRIPTION', $contract->content_html);

        $this->actingAs($hr)->get(route('admin.contracts.preview', $contract))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/html; charset=UTF-8')
            ->assertSee('STATUS')
            ->assertSee('converted-pdf-image');

        $this->actingAs($hr)->get(route('admin.contracts.download', $contract))
            ->assertOk()
            ->assertDownload();
    }

    public function test_hr_can_rebuild_a_converted_pdf_from_its_retained_original(): void
    {
        $department = Department::where('department_name', 'Chamber Services')->firstOrFail();
        $hr = $this->createUser('HR Manager', 'hr@example.com', 'super-admin');
        $recipient = $this->createUser('Jamie Rivera', 'jamie@example.com', 'employee', $department->id);
        $originalPath = 'contracts/original-pdfs/original.pdf';
        $editablePath = 'contracts/editable/current.html';
        $originalContents = 'retained original PDF';
        Storage::disk('local')->put($originalPath, $originalContents);
        Storage::disk('local')->put($editablePath, '<p>Old conversion</p>');
        $contract = Contract::create([
            'title' => 'Layout sample',
            'original_filename' => 'layout-sample.html',
            'storage_path' => $editablePath,
            'original_pdf_path' => $originalPath,
            'mime_type' => 'text/html',
            'file_size' => 20,
            'recipient_type' => 'individual',
            'department_id' => null,
            'created_by' => $hr->id,
            'sent_at' => now(),
            'content_html' => '<p>Old conversion</p>',
        ]);
        $contract->recipients()->create([
            'user_id' => $recipient->id,
            'status' => 'Received',
            'received_at' => now(),
        ]);

        $this->mock(ContractDocumentService::class)
            ->shouldReceive('extractUploadedHtml')
            ->once()
            ->with($originalContents, 'application/pdf', 'original.pdf')
            ->andReturn('<p>Rebuilt layout</p>');

        $this->actingAs($hr)->get(route('admin.contracts'))
            ->assertOk()
            ->assertSee('Rebuild from Original');

        $this->actingAs($hr)->post(route('admin.contracts.convert-editor', $contract))
            ->assertRedirect()
            ->assertSessionHas('status', 'The editable contract was rebuilt from its original PDF. Review it and resend it to recipients.');

        $contract->refresh();
        $this->assertSame($originalPath, $contract->original_pdf_path);
        $this->assertSame('Rebuilt layout', strip_tags($contract->content_html));
        $this->assertNotSame($editablePath, $contract->storage_path);
        $this->assertSame('Pending', $contract->recipients()->firstOrFail()->status);
        $this->assertNull($contract->recipients()->firstOrFail()->received_at);
        Storage::disk('local')->assertExists($originalPath);
        Storage::disk('local')->assertMissing($editablePath);
    }

    public function test_employees_from_each_department_only_see_home_and_their_assigned_contracts(): void
    {
        $departmentNames = [
            'Chamber Services',
            'Dual Training',
            'Government Affairs',
            'Trade Promotions',
            'Communications',
            'Internal Org',
            'Interns',
        ];
        $hr = $this->createUser('HR Manager', 'hr@example.com', 'super-admin');
        $departmentUsers = [];

        foreach ($departmentNames as $index => $departmentName) {
            $department = Department::where('department_name', $departmentName)->firstOrFail();
            $user = $this->createUser(
                'Employee '.$index,
                'employee'.$index.'@example.com',
                'employee',
                $department->id,
            );
            $departmentUsers[] = $user;

            $this->actingAs($user)->get(route('stay-tuned'))
                ->assertOk()
                ->assertSee('Contract progress')
                ->assertSee('Recent contracts')
                ->assertSee('Onboarding milestones')
                ->assertSee('Your HR essentials')
                ->assertSee('Leave requests')
                ->assertSee('My calendar')
                ->assertSee('employee-progress-segment empty', false)
                ->assertSee('HOME')
                ->assertSee('Contracts')
                ->assertDontSee(route('admin.users'))
                ->assertDontSee(route('admin.calendar'))
                ->assertDontSee(route('admin.leaves'))
                ->assertDontSee(route('admin.onboarding'))
                ->assertDontSee(route('admin.history'));
        }

        foreach ([0, 1] as $index) {
            $this->actingAs($hr)->post(route('admin.contracts.store'), [
                'title' => 'Private agreement '.$index,
                'file' => UploadedFile::fake()->create('agreement-'.$index.'.pdf', 1, 'application/pdf'),
                'recipient_type' => 'individual',
                'recipient_ids' => [$departmentUsers[$index]->id],
            ])->assertRedirect();
        }

        $this->actingAs($departmentUsers[0])->get(route('admin.contracts'))
            ->assertOk()
            ->assertSee('Private agreement 0')
            ->assertDontSee('Private agreement 1');
        $this->actingAs($departmentUsers[1])->get(route('admin.contracts'))
            ->assertOk()
            ->assertSee('Private agreement 1')
            ->assertDontSee('Private agreement 0');
    }

    public function test_intern_home_shows_contract_completion_action_and_hr_review_progress(): void
    {
        $hr = $this->createUser('HR Manager', 'hr@example.com', 'super-admin');
        $intern = $this->createUser('Taylor Intern', 'taylor@example.com', 'employee');
        Intern::create([
            'intern_no' => 'INT-DASH-001',
            'intern_name' => 'Taylor Intern',
            'designation' => 'IT Intern',
            'email' => $intern->email,
            'internship_status' => 'Active',
            'user_id' => $intern->id,
        ]);

        $addContract = function (string $title, string $responseMode, string $status, ?string $feedback = null) use ($hr, $intern): void {
            $contract = Contract::create([
                'title' => $title,
                'original_filename' => $title.'.pdf',
                'storage_path' => 'contracts/'.str()->slug($title).'.pdf',
                'mime_type' => 'application/pdf',
                'file_size' => 1024,
                'recipient_type' => 'individual',
                'created_by' => $hr->id,
                'sent_at' => now(),
                'response_mode' => $responseMode,
            ]);
            $contract->recipients()->create([
                'user_id' => $intern->id,
                'status' => $status,
                'opened_at' => $status === 'Pending' ? null : now(),
                'review_feedback' => $feedback,
            ]);
        };

        $addContract('Final policy', 'as_is', 'Opened');
        $addContract('Agreement awaiting review', 'requires_return', 'Submitted');
        $addContract('Agreement to revise', 'requires_return', 'Changes Requested', 'Please update the start date.');
        $finalPolicy = Contract::where('title', 'Final policy')->firstOrFail();
        $revisionContract = Contract::where('title', 'Agreement to revise')->firstOrFail();

        $this->actingAs($intern)->get(route('stay-tuned'))
            ->assertOk()
            ->assertSee('Hi, Taylor Intern')
            ->assertSee('IT Intern · GPCCI')
            ->assertSee('33%')
            ->assertSee('aria-valuenow="33"', false)
            ->assertSee('aria-valuetext="1 complete, 1 needs action, 1 with HR"', false)
            ->assertSee('employee-progress-segment complete', false)
            ->assertSee('employee-progress-segment action', false)
            ->assertSee('employee-progress-segment review', false)
            ->assertSee('Onboarding milestones')
            ->assertSee('Profile')
            ->assertSee('Your work profile is on file.')
            ->assertSee('Your submitted documents are with HR.')
            ->assertSee('Your HR essentials')
            ->assertSee('Action required')
            ->assertSee('Waiting for HR')
            ->assertSee('Complete')
            ->assertSee('data-employee-contract-filter="action"', false)
            ->assertSee('data-employee-contract-status="revision"', false)
            ->assertSee('data-employee-contract-filter-empty', false)
            ->assertSee('1 item needs your attention')
            ->assertSee('Waiting for HR')
            ->assertSee('Revision requested')
            ->assertSee('PRIORITY QUEUE')
            ->assertSee('Action center')
            ->assertSee('Start with these contracts that need your attention.')
            ->assertSee('Agreement to revise')
            ->assertSee('Waiting for HR')
            ->assertSee('View all contracts')
            ->assertSee('Please update the start date.')
            ->assertSee('data-employee-home-contract-open', false)
            ->assertSee('aria-controls="employee-contract-dialog-'.$finalPolicy->id.'"', false)
            ->assertSee('data-contract-preview', false)
            ->assertSee('action="'.route('admin.contracts.response.submit', $revisionContract).'"', false);

        $this->actingAs($intern)->get(route('admin.contracts'))
            ->assertOk()
            ->assertSee('id="contract-'.$finalPolicy->id.'"', false)
            ->assertSee('data-employee-contract-card', false)
            ->assertSee('role="button"', false)
            ->assertSee('aria-expanded="false"', false)
            ->assertSee('employee-contract-details-dialog', false)
            ->assertSee('data-employee-contract-preview', false)
            ->assertSee('data-employee-contract-actions-slot', false)
            ->assertSee('name="employee_contract_modal_id"', false);

        $this->withHeader('referer', route('stay-tuned'))->actingAs($intern)
            ->post(route('admin.contracts.response.submit', $revisionContract), [
                'employee_dashboard_contract_id' => $revisionContract->id,
                'file' => UploadedFile::fake()->create('revised-agreement.pdf', 12, 'application/pdf'),
            ])
            ->assertRedirect(route('stay-tuned'))
            ->assertSessionHasAll([
                'status' => 'Your completed contract was sent to HR for review.',
                'open_employee_contract' => $revisionContract->id,
            ]);
        $this->assertDatabaseHas('contract_recipients', [
            'contract_id' => $revisionContract->id,
            'user_id' => $intern->id,
            'status' => 'Submitted',
        ]);
        $this->withHeader('referer', route('admin.contracts'))->actingAs($intern)
            ->post(route('admin.contracts.response.submit', $revisionContract), [
                'employee_contract_modal_id' => $revisionContract->id,
                'file' => UploadedFile::fake()->create('revised-agreement-final.pdf', 13, 'application/pdf'),
            ])
            ->assertRedirect(route('admin.contracts'))
            ->assertSessionHas('open_employee_contract_modal', $revisionContract->id);
    }

    public function test_hr_can_create_and_send_a_sanitized_personalized_template_as_pdf_or_word(): void
    {
        $department = Department::where('department_name', 'Chamber Services')->firstOrFail();
        $hr = $this->createUser('HR Manager', 'hr@example.com', 'super-admin');
        $recipient = $this->createUser('Jamie Rivera', 'jamie@example.com', 'employee', $department->id);
        $employee = Employee::create([
            'employee_no' => 'EMP-105',
            'first_name' => 'Jamie',
            'last_name' => 'Rivera',
            'email' => 'jamie@example.com',
            'department_id' => $department->id,
            'position' => 'HR Analyst',
            'hire_date' => '2026-02-01',
            'period' => '6 months',
        ]);
        $recipient->update(['employee_id' => $employee->id]);

        $this->actingAs($hr)->get(route('admin.contracts'))
            ->assertOk()
            ->assertSee('Insert table')
            ->assertSee('Add header')
            ->assertSee('Add footer')
            ->assertSee('Starting Date')
            ->assertSee('Period');

        $this->actingAs($hr)->post(route('admin.contracts.store'), [
            'contract_source' => 'editor',
            'title' => 'Employment agreement',
            'content_html' => '<header><p>Confidential: [Department]</p></header><h1>Hi [User Full Name]</h1><table><thead><tr><th>Employee</th><th>ID</th></tr></thead><tbody><tr><td>[User Full Name]</td><td>[Employee ID]</td></tr></tbody></table><p>[Work Email] · [Department] · [Designation] · [Starting Date] · [Period] · [Role] · [Status]</p><footer><p>Contact: [Work Email]</p></footer><script>window.alert(1)</script>',
            'recipient_type' => 'individual',
            'recipient_ids' => [$recipient->id],
        ])->assertRedirect()
            ->assertSessionHas('status', 'Contract uploaded and sent to 1 recipient.');

        $contract = Contract::with('recipients')->firstOrFail();
        $this->assertNotNull($contract->content_html);
        $this->assertStringNotContainsString('<script', $contract->content_html);
        $this->assertStringContainsString('<header>', $contract->content_html);
        $this->assertStringContainsString('<table>', $contract->content_html);
        $this->assertStringContainsString('<footer>', $contract->content_html);
        Storage::disk('local')->assertExists($contract->storage_path);
        $personalized = app(ContractDocumentService::class)->personalizeHtml($contract->content_html, $recipient);
        $this->assertStringContainsString('Confidential: Chamber Services', $personalized);
        $this->assertStringContainsString('Hi Jamie Rivera', $personalized);
        $this->assertStringContainsString('jamie@example.com', $personalized);
        $this->assertStringContainsString('Chamber Services', $personalized);
        $this->assertStringContainsString('EMP-105', $personalized);
        $this->assertStringContainsString('HR Analyst', $personalized);
        $this->assertStringContainsString('February 1, 2026', $personalized);
        $this->assertStringContainsString('6 months', $personalized);
        $this->assertStringContainsString((string) Role::where('slug', 'employee')->value('name'), $personalized);
        $this->assertStringContainsString('Active', $personalized);
        $docxContents = app(ContractDocumentService::class)->renderDocx($personalized);
        $docxPath = tempnam(sys_get_temp_dir(), 'contract-export-test-');
        if ($docxPath === false) {
            $this->fail('Unable to allocate a temporary Word document.');
        }
        try {
            $this->assertNotFalse(file_put_contents($docxPath, $docxContents));
            $archive = new \ZipArchive;
            $this->assertTrue($archive->open($docxPath) === true);
            $headerXml = (string) $archive->getFromName('word/header1.xml');
            $footerXml = (string) $archive->getFromName('word/footer1.xml');
            $documentXml = (string) $archive->getFromName('word/document.xml');
            $relationshipsXml = (string) $archive->getFromName('word/_rels/document.xml.rels');
            $archive->close();
            $this->assertStringContainsString('Confidential: Chamber Services', $headerXml);
            $this->assertStringContainsString('Contact: jamie@example.com', $footerXml);
            $this->assertStringContainsString('<w:tbl>', $documentXml);
            $this->assertStringContainsString('/header', $relationshipsXml);
            $this->assertStringContainsString('/footer', $relationshipsXml);
            foreach ([$headerXml, $footerXml, $documentXml, $relationshipsXml] as $xmlContents) {
                $xml = new \DOMDocument;
                $this->assertTrue($xml->loadXML($xmlContents));
            }
        } finally {
            unlink($docxPath);
        }

        $this->actingAs($recipient)
            ->get(route('admin.contracts.download', [$contract, 'format' => 'pdf']))
            ->assertHeader('content-type', 'application/pdf')
            ->assertDownload('employment-agreement.pdf');
        $this->actingAs($recipient)
            ->get(route('admin.contracts.download', [$contract, 'format' => 'docx']))
            ->assertDownload('employment-agreement.docx');
        $this->actingAs($recipient)
            ->get(route('admin.contracts.preview', $contract))
            ->assertHeader('content-type', 'text/html; charset=UTF-8');
        $this->actingAs($recipient)
            ->get(route('admin.contracts.preview', [$contract, 'track_open' => 1]))
            ->assertOk();
        $oldStoragePath = $contract->storage_path;
        $this->actingAs($hr)->put(route('admin.contracts.update', $contract), [
            'contract_source' => 'editor',
            'title' => 'Employment agreement',
            'content_html' => '<p>Updated terms for [User Full Name]</p>',
            'recipient_type' => 'individual',
            'recipient_ids' => [$recipient->id],
        ])->assertRedirect();
        $contract->refresh()->load('recipients');
        Storage::disk('local')->assertMissing($oldStoragePath);
        $this->assertSame('Pending', $contract->recipients->firstOrFail()->status);
        $this->assertNull($contract->recipients->firstOrFail()->opened_at);
        $this->assertStringContainsString('Updated terms', $contract->content_html);
        $this->actingAs($hr)
            ->get(route('admin.contracts'))
            ->assertOk()
            ->assertSee('Create contract')
            ->assertSee('User Full Name')
            ->assertSee('Employment agreement');
    }

    public function test_personalized_start_date_and_period_support_intern_recipients(): void
    {
        $user = $this->createUser('Jordan Lee', 'jordan@example.com', 'employee');
        Intern::create([
            'intern_no' => 'INT-START-001',
            'intern_name' => 'Jordan Lee',
            'email' => 'jordan@example.com',
            'internship_start_date' => '2026-03-15',
            'period' => '12 weeks',
            'user_id' => $user->id,
        ]);

        $personalized = app(ContractDocumentService::class)
            ->personalizeHtml('[Starting Date] / [Period]', $user);

        $this->assertSame('March 15, 2026 / 12 weeks', $personalized);
    }

    public function test_hr_can_edit_and_delete_contracts_and_review_the_changes_in_system_history(): void
    {
        $department = Department::where('department_name', 'Chamber Services')->firstOrFail();
        $hr = $this->createUser('HR Manager', 'hr@example.com', 'super-admin');
        $firstRecipient = $this->createUser('Jamie Rivera', 'jamie@example.com', 'employee', $department->id);
        $secondRecipient = $this->createUser('Taylor Park', 'taylor@example.com', 'employee', $department->id);

        $this->actingAs($hr)->post(route('admin.contracts.store'), [
            'title' => 'Original agreement',
            'file' => UploadedFile::fake()->create('original.pdf', 12, 'application/pdf'),
            'recipient_type' => 'individual',
            'recipient_ids' => [$firstRecipient->id],
        ])->assertRedirect();

        $contract = Contract::with('recipients')->firstOrFail();
        $oldStoragePath = $contract->storage_path;
        $this->actingAs($firstRecipient)
            ->get(route('admin.contracts.preview', [$contract, 'track_open' => 1]))
            ->assertOk();
        $this->actingAs($firstRecipient)->put(route('admin.contracts.update', $contract), [])->assertForbidden();
        $this->actingAs($firstRecipient)->delete(route('admin.contracts.destroy', $contract))->assertForbidden();
        $this->actingAs($firstRecipient)->get(route('admin.history'))->assertForbidden();

        $this->actingAs($hr)->put(route('admin.contracts.update', $contract), [
            'title' => 'Updated agreement',
            'file' => UploadedFile::fake()->create('revised.pdf', 18, 'application/pdf'),
            'recipient_type' => 'individual',
            'recipient_ids' => [$firstRecipient->id, $secondRecipient->id],
        ])->assertRedirect()
            ->assertSessionHas('status', 'Contract updated successfully.');

        $contract->refresh()->load('recipients');
        Storage::disk('local')->assertMissing($oldStoragePath);
        Storage::disk('local')->assertExists($contract->storage_path);
        $this->assertSame('Updated agreement', $contract->title);
        $this->assertSame('revised.pdf', $contract->original_filename);
        $this->assertEqualsCanonicalizing(
            [$firstRecipient->id, $secondRecipient->id],
            $contract->recipients->pluck('user_id')->all(),
        );
        foreach ($contract->recipients as $recipient) {
            $this->assertSame('Pending', $recipient->status);
            $this->assertNull($recipient->received_at);
            $this->assertNull($recipient->opened_at);
        }

        $updateLog = AuditLog::where('event_key', 'contract.updated')->firstOrFail();
        $this->assertTrue($updateLog->details['opened_status_reset']);
        $this->assertSame('Original agreement', $updateLog->details['title']['from']);
        $this->assertSame('Updated agreement', $updateLog->details['title']['to']);
        $this->actingAs($hr)->get(route('admin.history'))
            ->assertOk()
            ->assertSee('History')
            ->assertSee('Contract updated')
            ->assertSee('Updated agreement');

        $this->actingAs($hr)->delete(route('admin.contracts.destroy', $contract))
            ->assertRedirect()
            ->assertSessionHas('status', 'Contract deleted successfully.');
        $this->assertDatabaseMissing('contracts', ['id' => $contract->id]);
        Storage::disk('local')->assertMissing($contract->storage_path);
        $this->assertDatabaseHas('audit_logs', [
            'event_key' => 'contract.deleted',
            'entity_type' => 'contract',
            'entity_id' => (string) $contract->id,
        ]);
        $this->actingAs($hr)->get(route('admin.history'))
            ->assertOk()
            ->assertSee('Contract deleted')
            ->assertSee('revised.pdf');
    }

    private function createUser(string $name, string $email, string $roleSlug, ?int $departmentId = null): User
    {
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password_hash' => Hash::make('StrongPass123!'),
            'email_verified_at' => now(),
            'department_id' => $departmentId,
            'status' => 'Active',
        ]);
        $user->roles()->attach(Role::where('slug', $roleSlug)->firstOrFail());
        $user->ensurePersonalContractFolder();

        return $user;
    }
}
