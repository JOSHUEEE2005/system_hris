<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CompanyHoliday;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CompanyHolidayController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'holiday_date' => ['required', 'date', 'unique:company_holidays,holiday_date'],
            'name' => ['required', 'string', 'max:150'],
        ]);
        $holiday = CompanyHoliday::create([
            ...$data,
            'created_by' => $request->user()->id,
        ]);
        AuditLog::create([
            'actor_user_id' => $request->user()->id,
            'event_key' => 'company_holiday.created',
            'entity_type' => 'company_holiday',
            'entity_id' => (string) $holiday->id,
        ]);

        return back()->with('status', 'Company holiday added.');
    }

    public function destroy(Request $request, CompanyHoliday $holiday): RedirectResponse
    {
        AuditLog::create([
            'actor_user_id' => $request->user()->id,
            'event_key' => 'company_holiday.deleted',
            'entity_type' => 'company_holiday',
            'entity_id' => (string) $holiday->id,
        ]);
        $holiday->delete();

        return back()->with('status', 'Company holiday removed.');
    }
}
