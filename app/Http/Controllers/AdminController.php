<?php

namespace App\Http\Controllers;

use App\Mail\UserApprovedMail;
use App\Mail\UserRejectedMail;
use App\Models\EmployeeProfile;
use App\Models\PersonnelType;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    private const LEAVE_CARD_RULES = [
        'inclusive_period' => 'nullable|string|max:255',
        'nature_of_activity' => 'nullable|string|max:255',
        'no_of_days_credited' => 'nullable|numeric|min:0',
        'dso_no_vsr' => 'nullable|string|max:255',
        'inclusive_dates' => 'nullable|string|max:255',
        'no_days_leave' => 'nullable|numeric|min:0',
        'service_cred_bal' => 'nullable|numeric|min:0',
        'leave_without_pay' => 'nullable|numeric|min:0',
        'nature_of_leave' => 'nullable|string|max:255',
        'dso_no_rol' => 'nullable|string|max:255',
        'remarks' => 'nullable|string|max:255',
    ];

    public function all_users()
    {
        $users = User::with('employeeProfile.personnelType')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        return view('admin.sidebar.all_users')->with('users', $users);
    }

    public function pending_users()
    {
        $users = User::with('employeeProfile.personnelType')->get();

        return view('admin.sidebar.pending_users')->with('users', $users);
    }

    public function approved_users()
    {
        $users = User::with('employeeProfile.personnelType')
            ->where('usertype', '!=', 'admin')
            ->where('status', 'active')
            ->whereNotNull('email_verified_at')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        return view('admin.sidebar.approved_users')->with('users', $users);
    }

    public function rejected_users()
    {
        $users = User::with('employeeProfile.personnelType')->get();

        return view('admin.sidebar.rejected_users')->with('users', $users);
    }

    public function getUserDetails(Request $request)
    {
        $userId = $request->input('id');
        $user = User::with('employeeProfile.personnelType')->find($userId);

        if ($user) {
            $profile = $user->employeeProfile;

            return response()->json([
                'name' => $user->name,
                'email' => $user->email,
                'position' => $profile?->position,
                'date_employed' => $profile?->date_employed?->toDateString(),
                'sex' => $profile?->sex,
                'date_of_birth' => $profile?->date_of_birth?->toDateString(),
                'place_of_birth' => $profile?->place_of_birth,
                'employee_number' => $profile?->employee_number,
                'station' => $profile?->station,
                'civil_status' => $profile?->civil_status,
                'personnel_type' => $profile?->personnelType?->name ?? 'N/A',
                'status' => $user->status,
            ]);
        }

        return response()->json(['error' => 'User not found'], 404);
    }

    public function approveUser($id)
    {
        $user = User::find($id);

        if (! $user) {
            return response()->json(['message' => 'User not found!'], 404);
        }

        $notificationQueued = DB::transaction(function () use ($user) {
            $updated = User::query()
                ->whereKey($user->getKey())
                ->where('status', 'pending')
                ->update(['status' => 'active']);

            if (! $updated) {
                return false;
            }

            $user->refresh();
            Mail::to($user->email)->queue(new UserApprovedMail($user));

            return true;
        });

        $user->refresh();

        return response()->json([
            'message' => $notificationQueued
                ? 'User approved successfully!'
                : 'User status was already decided.',
            'notification_queued' => $notificationQueued,
            'status' => $user->status,
        ]);
    }

    public function rejectUser($id)
    {
        $user = User::find($id);

        if (! $user) {
            return response()->json(['message' => 'User not found!'], 404);
        }

        $notificationQueued = DB::transaction(function () use ($user) {
            $updated = User::query()
                ->whereKey($user->getKey())
                ->where('status', 'pending')
                ->update(['status' => 'rejected']);

            if (! $updated) {
                return false;
            }

            $user->refresh();
            Mail::to($user->email)->queue(new UserRejectedMail($user));

            return true;
        });

        $user->refresh();

        return response()->json([
            'message' => $notificationQueued
                ? 'User rejected successfully!'
                : 'User status was already decided.',
            'notification_queued' => $notificationQueued,
            'status' => $user->status,
        ]);
    }

    public function leave_cards()
    {
        $users = User::with('employeeProfile.personnelType')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        return view('admin.sidebar.leave_cards')->with('users', $users);
    }

    public function show($employee_number)
    {
        $profile = EmployeeProfile::with(['user', 'personnelType'])
            ->where('employee_number', $employee_number)
            ->firstOrFail();
        $user = $profile->user;
        $cardInfoss = $profile->leaveCardQuery()
            ->orderBy('id')
            ->get();

        return view('admin.sidebar.individual_lc', compact('cardInfoss', 'profile', 'user'));
    }

    public function update(Request $request, string $cardType, int $id)
    {
        $modelClass = PersonnelType::leaveCardModelClass($cardType);
        $leaveCard = $modelClass::query()->findOrFail($id);
        $leaveCard->update($this->validatedLeaveCardAttributes($request, $cardType));

        return response()->json(['success' => true, 'message' => 'Row updated successfully.']);
    }

    public function destroy(string $cardType, int $id)
    {
        $modelClass = PersonnelType::leaveCardModelClass($cardType);
        $modelClass::query()->findOrFail($id)->delete();

        return response()->json(['success' => true, 'message' => 'Row deleted successfully.']);
    }

    public function store(Request $request)
    {
        $validated = $request->validate(self::LEAVE_CARD_RULES + [
            'employee_number' => 'required|exists:employee_profiles,employee_number',
        ]);

        $profile = EmployeeProfile::query()
            ->where('employee_number', $validated['employee_number'])
            ->firstOrFail();

        $modelClass = $profile->leaveCardModelClass();
        $cardType = $profile->personnelType->code;

        $attributes = $this->mapToLeaveCardColumns($validated, $cardType);
        $attributes['employee_profile_id'] = $profile->user_id;

        $leaveCard = $modelClass::create($attributes);

        return response()->json([
            'success' => true,
            'message' => 'Entry added successfully!',
            'data' => $leaveCard,
        ]);
    }

    public function getRemarks(Request $request)
    {
        $validated = $request->validate([
            'id' => 'required|integer',
            'cardType' => ['required', Rule::in([PersonnelType::CODE_TEACHING, PersonnelType::CODE_NON_TEACHING])],
        ]);

        $modelClass = PersonnelType::leaveCardModelClass($validated['cardType']);
        $query = $modelClass::query()->whereKey($validated['id']);

        $user = $request->user();
        if ($user->usertype !== 'admin') {
            $query->where('employee_profile_id', $user->id);
        }

        $leaveCard = $query->first();

        if (! $leaveCard) {
            return response()->json(['error' => 'Record not found.'], 404);
        }

        $remarksColumn = $this->leaveCardFieldMap($validated['cardType'])['remarks'];

        return response()->json([
            'remarks' => $leaveCard->{$remarksColumn},
        ]);
    }

    private function validatedLeaveCardAttributes(Request $request, string $cardType): array
    {
        return $this->mapToLeaveCardColumns($request->validate(self::LEAVE_CARD_RULES), $cardType);
    }

    /**
     * Translate validated request fields into the column names of one card type.
     */
    private function mapToLeaveCardColumns(array $validated, string $cardType): array
    {
        $attributes = [];

        foreach ($this->leaveCardFieldMap($cardType) as $requestField => $column) {
            if (array_key_exists($requestField, $validated)) {
                $attributes[$column] = $validated[$requestField];
            }
        }

        return $attributes;
    }

    private function leaveCardFieldMap(string $cardType): array
    {
        return match ($cardType) {
            PersonnelType::CODE_TEACHING => [
                'inclusive_period' => 'inclusive_period',
                'nature_of_activity' => 'nature_of_activity',
                'no_of_days_credited' => 'days_credited',
                'dso_no_vsr' => 'vacation_service_dso_number',
                'inclusive_dates' => 'inclusive_leave_dates',
                'no_days_leave' => 'days_with_pay',
                'service_cred_bal' => 'service_credit_balance',
                'leave_without_pay' => 'days_without_pay',
                'nature_of_leave' => 'nature_of_leave',
                'dso_no_rol' => 'record_of_leave_dso_number',
                'remarks' => 'remarks',
            ],
            PersonnelType::CODE_NON_TEACHING => [
                'inclusive_period' => 'period',
                'nature_of_activity' => 'particulars',
                'no_of_days_credited' => 'vacation_leave_earned',
                'dso_no_vsr' => 'vacation_leave_with_pay',
                'inclusive_dates' => 'vacation_leave_balance',
                'no_days_leave' => 'vacation_leave_without_pay',
                'leave_without_pay' => 'sick_leave_earned',
                'service_cred_bal' => 'sick_leave_with_pay',
                'nature_of_leave' => 'sick_leave_balance',
                'dso_no_rol' => 'sick_leave_without_pay',
                'remarks' => 'leave_application_action',
            ],
        };
    }
}
