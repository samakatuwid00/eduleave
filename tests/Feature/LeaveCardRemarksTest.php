<?php

use App\Models\NonTeachingLeaveCard;
use App\Models\PersonnelType;
use App\Models\TeachingLeaveCard;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function employeeWithProfile(string $code, string $employeeNumber): User
{
    $user = User::factory()->create(['status' => 'active']);
    $user->employeeProfile()->create([
        'employee_number' => $employeeNumber,
        'personnel_type_id' => PersonnelType::query()->where('code', $code)->firstOrFail()->getKey(),
        'position' => 'Staff',
        'date_employed' => '2020-01-15',
        'sex' => 'Female',
        'date_of_birth' => '1990-05-20',
        'place_of_birth' => 'Manila',
        'station' => 'Central School',
        'civil_status' => 'Single',
    ]);

    return $user;
}

test('remarks are read from the table named by cardType, not the first table holding that id', function () {
    $teacher = employeeWithProfile(PersonnelType::CODE_TEACHING, 'EMP-T1');
    $staff = employeeWithProfile(PersonnelType::CODE_NON_TEACHING, 'EMP-N1');

    $teachingCard = TeachingLeaveCard::create([
        'employee_profile_id' => $teacher->id,
        'remarks' => 'TEACHING REMARK',
    ]);
    $nonTeachingCard = NonTeachingLeaveCard::create([
        'employee_profile_id' => $staff->id,
        'leave_application_action' => 'NON TEACHING REMARK',
    ]);

    // The collision the fix targets: both rows share id 1 in their own table.
    expect($teachingCard->getKey())->toBe($nonTeachingCard->getKey());

    $this->actingAs($staff)
        ->getJson('/get-remarks?id='.$nonTeachingCard->getKey().'&cardType='.PersonnelType::CODE_NON_TEACHING)
        ->assertOk()
        ->assertJson(['remarks' => 'NON TEACHING REMARK']);

    $this->actingAs($teacher)
        ->getJson('/get-remarks?id='.$teachingCard->getKey().'&cardType='.PersonnelType::CODE_TEACHING)
        ->assertOk()
        ->assertJson(['remarks' => 'TEACHING REMARK']);
});

test('a non-admin cannot read another employee remarks', function () {
    $owner = employeeWithProfile(PersonnelType::CODE_TEACHING, 'EMP-T2');
    $intruder = employeeWithProfile(PersonnelType::CODE_TEACHING, 'EMP-T3');

    $card = TeachingLeaveCard::create([
        'employee_profile_id' => $owner->id,
        'remarks' => 'PRIVATE REMARK',
    ]);

    $this->actingAs($intruder)
        ->getJson('/get-remarks?id='.$card->getKey().'&cardType='.PersonnelType::CODE_TEACHING)
        ->assertNotFound()
        ->assertJsonMissing(['remarks' => 'PRIVATE REMARK']);
});

test('an admin can read any employee remarks', function () {
    $admin = User::factory()->create(['usertype' => 'admin']);
    $owner = employeeWithProfile(PersonnelType::CODE_TEACHING, 'EMP-T4');

    $card = TeachingLeaveCard::create([
        'employee_profile_id' => $owner->id,
        'remarks' => 'ADMIN VISIBLE REMARK',
    ]);

    $this->actingAs($admin)
        ->getJson('/get-remarks?id='.$card->getKey().'&cardType='.PersonnelType::CODE_TEACHING)
        ->assertOk()
        ->assertJson(['remarks' => 'ADMIN VISIBLE REMARK']);
});

test('an unknown cardType is rejected', function () {
    $teacher = employeeWithProfile(PersonnelType::CODE_TEACHING, 'EMP-T5');

    $this->actingAs($teacher)
        ->getJson('/get-remarks?id=1&cardType=legacy_card_info')
        ->assertStatus(422);
});
