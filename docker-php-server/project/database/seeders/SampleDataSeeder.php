<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Client;
use App\Models\ClientLocation;
use App\Models\complainant;
use App\Models\Contact;
use App\Models\Contract;
use App\Models\DutyTime;
use App\Models\DutyTimeType;
use App\Models\Expense;
use App\Models\Guard;
use App\Models\GuardArms;
use App\Models\GuardTraining;
use App\Models\GuardType;
use App\Models\Incident;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoicePayment;
use App\Models\Leave;
use App\Models\PayRoll;
use App\Models\Scheduling;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class SampleDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // ดึง owner user เพื่อใช้เป็น parent_id
        $owner = User::where('type', 'owner')->first();
        if (!$owner) {
            $this->command->error('Owner user not found. Please run DefaultDataUsersTableSeeder first.');
            return;
        }

        $parentId = $owner->id;

        // ลบข้อมูลตัวอย่างเก่าก่อน (ถ้ามี)
        $this->command->info('Cleaning up old sample data...');
        
        // ลบข้อมูลที่เชื่อมโยงกัน (ต้องลบตามลำดับ dependency)
        InvoicePayment::where('parent_id', $parentId)->delete();
        
        // ลบ InvoiceItem ที่เชื่อมกับ Invoices ของ owner นี้
        $invoiceIds = Invoice::where('parent_id', $parentId)->pluck('id');
        InvoiceItem::whereIn('invoice_id', $invoiceIds)->delete();
        Invoice::where('parent_id', $parentId)->delete();
        
        PayRoll::where('parent_id', $parentId)->delete();
        complainant::where('parent_id', $parentId)->delete();
        Contract::where('parent_id', $parentId)->delete();
        
        // ลบ GuardArms และ GuardTraining ที่เชื่อมกับ Guards ของ owner นี้
        $guardUserIds = Guard::where('parent_id', $parentId)->pluck('user_id');
        GuardArms::whereIn('user_id', $guardUserIds)->delete();
        GuardTraining::whereIn('user_id', $guardUserIds)->delete();
        
        Expense::where('parent_id', $parentId)->delete();
        Attendance::where('parent_id', $parentId)->delete();
        Leave::where('parent_id', $parentId)->delete();
        Incident::where('parent_id', $parentId)->delete();
        Scheduling::where('parent_id', $parentId)->delete();
        DutyTime::where('parent_id', $parentId)->delete();
        DutyTimeType::where('parent_id', $parentId)->delete();
        
        // ลบ ClientLocation ที่เชื่อมกับ Clients ของ owner นี้
        $clientIds = Client::where('parent_id', $parentId)->pluck('id');
        ClientLocation::whereIn('client_id', $clientIds)->delete();
        Client::where('parent_id', $parentId)->delete();
        
        // ลบ Guards ก่อน แล้วค่อยลบ Users
        Guard::where('parent_id', $parentId)->delete();
        GuardType::where('parent_id', $parentId)->delete();
        Contact::where('parent_id', $parentId)->delete();
        
        // ลบ Users ที่เป็น guard, client, และ manager ที่สร้างจาก seeder นี้
        User::where('parent_id', $parentId)
            ->whereIn('type', ['security guard', 'client', 'manager'])
            ->whereIn('email', [
                'somchai.guard1@example.com',
                'somying.guard2@example.com',
                'wichai.guard3@example.com',
                'prasert.guard4@example.com',
                'suda.guard5@example.com',
                'client1@example.com',
                'client2@example.com',
                'client3@example.com',
                'client4@example.com',
                'client5@example.com',
                'manager1@example.com',
                'manager2@example.com',
                'manager3@example.com',
                'manager4@example.com',
            ])->delete();
        
        // ลบ Owner users ที่สร้างเพิ่มเติมจาก seeder นี้ (ถ้ามี super admin)
        $superAdmin = User::where('type', 'super admin')->first();
        if ($superAdmin) {
            User::where('parent_id', $superAdmin->id)
                ->where('type', 'owner')
                ->whereIn('email', [
                    'owner2@example.com',
                    'owner3@example.com',
                ])->delete();
        }

        // 0. สร้าง Users ใน Role ต่างๆ (Manager, Owner เพิ่มเติม)
        $this->command->info('Creating Users in different roles...');
        
        // สร้าง Manager Users (4-5 รายการ)
        $managerRole = Role::where('name', 'manager')->where('parent_id', $parentId)->first();
        if ($managerRole) {
            $managerUsers = [];
            $managerUserData = [
                ['name' => 'ผู้จัดการ สมชาย', 'email' => 'manager1@example.com', 'phone_number' => '0811111111'],
                ['name' => 'ผู้จัดการ สมหญิง', 'email' => 'manager2@example.com', 'phone_number' => '0822222222'],
                ['name' => 'ผู้จัดการ วิชัย', 'email' => 'manager3@example.com', 'phone_number' => '0833333333'],
                ['name' => 'ผู้จัดการ ประเสริฐ', 'email' => 'manager4@example.com', 'phone_number' => '0844444444'],
            ];

            foreach ($managerUserData as $userData) {
                $managerUser = User::create([
                    'name' => $userData['name'],
                    'email' => $userData['email'],
                    'password' => Hash::make('123456'),
                    'type' => 'manager',
                    'lang' => 'thai',
                    'email_verified_at' => now(),
                    'profile' => 'avatar.jpg',
                    'phone_number' => $userData['phone_number'],
                    'parent_id' => $parentId,
                    'is_active' => 1,
                ]);
                $managerUser->assignRole($managerRole);
                $managerUsers[] = $managerUser;
            }
            $this->command->info('Created ' . count($managerUsers) . ' Manager users');
        }

        // สร้าง Owner Users เพิ่มเติม (2-3 รายการ) - ถ้าเป็น super admin
        $superAdmin = User::where('type', 'super admin')->first();
        if ($superAdmin) {
            $ownerRole = Role::where('name', 'owner')->where('parent_id', $superAdmin->id)->first();
            if ($ownerRole) {
                $ownerUsers = [];
                $ownerUserData = [
                    ['name' => 'เจ้าของกิจการ A', 'email' => 'owner2@example.com', 'phone_number' => '0911111111'],
                    ['name' => 'เจ้าของกิจการ B', 'email' => 'owner3@example.com', 'phone_number' => '0922222222'],
                ];

                foreach ($ownerUserData as $userData) {
                    $ownerUser = User::create([
                        'name' => $userData['name'],
                        'email' => $userData['email'],
                        'password' => Hash::make('123456'),
                        'type' => 'owner',
                        'lang' => 'thai',
                        'email_verified_at' => now(),
                        'profile' => 'avatar.jpg',
                        'phone_number' => $userData['phone_number'],
                        'subscription' => 1,
                        'subscription_expire_date' => Carbon::now()->addMonths(1)->format('Y-m-d'),
                        'parent_id' => $superAdmin->id,
                    ]);
                    $ownerUser->assignRole($ownerRole);
                    $ownerUsers[] = $ownerUser;
                }
                $this->command->info('Created ' . count($ownerUsers) . ' additional Owner users');
            }
        }

        // 1. สร้าง Guard Types (4-5 รายการ)
        $this->command->info('Creating Guard Types...');
        $guardTypes = [];
        $guardTypeNames = ['Security Guard', 'Patrol Guard', 'Access Control Guard', 'Event Security', 'VIP Protection'];
        foreach ($guardTypeNames as $name) {
            $guardTypes[] = GuardType::create([
                'name' => $name,
                'parent_id' => $parentId,
            ]);
        }

        // 2. สร้าง Users สำหรับ Guards (4-5 รายการ)
        $this->command->info('Creating Guard Users...');
        $guardUsers = [];
        $guardUserData = [
            ['name' => 'สมชาย ใจดี', 'email' => 'somchai.guard1@example.com', 'phone_number' => '0812345678'],
            ['name' => 'สมหญิง รักงาน', 'email' => 'somying.guard2@example.com', 'phone_number' => '0823456789'],
            ['name' => 'วิชัย ปลอดภัย', 'email' => 'wichai.guard3@example.com', 'phone_number' => '0834567890'],
            ['name' => 'ประเสริฐ มั่นคง', 'email' => 'prasert.guard4@example.com', 'phone_number' => '0845678901'],
            ['name' => 'สุดา ระวังภัย', 'email' => 'suda.guard5@example.com', 'phone_number' => '0856789012'],
        ];

        // ดึง role สำหรับ security guard
        $guardRole = Role::where('name', 'security guard')->where('parent_id', $parentId)->first();
        
        foreach ($guardUserData as $index => $userData) {
            $guardUser = User::create([
                'name' => $userData['name'],
                'email' => $userData['email'],
                'password' => Hash::make('123456'),
                'type' => 'security guard',
                'lang' => 'thai',
                'email_verified_at' => now(),
                'profile' => 'avatar.jpg',
                'phone_number' => $userData['phone_number'],
                'parent_id' => $parentId,
            ]);
            
            // Assign role ถ้ามี
            if ($guardRole) {
                $guardUser->assignRole($guardRole);
            }
            
            $guardUsers[] = $guardUser;
        }

        // 3. สร้าง Guards (4-5 รายการ)
        $this->command->info('Creating Guards...');
        $guards = [];
        foreach ($guardUsers as $index => $guardUser) {
            $guards[] = Guard::create([
                'user_id' => $guardUser->id,
                'guard_id' => $index + 1,
                'guard_type' => $guardTypes[$index % count($guardTypes)]->id,
                'language' => 'thai',
                'join_date' => Carbon::now()->subMonths(rand(1, 12))->format('Y-m-d'),
                'gender' => $index % 2 == 0 ? 'Male' : 'Female',
                'dob' => Carbon::now()->subYears(rand(25, 45))->format('Y-m-d'),
                'height' => rand(160, 185) + (rand(0, 99) / 100),
                'weight' => rand(55, 85) + (rand(0, 99) / 100),
                'city' => 'กรุงเทพมหานคร',
                'state' => 'กรุงเทพมหานคร',
                'country' => 'Thailand',
                'zip_code' => '10000',
                'address' => '123 ถนนตัวอย่าง แขวงตัวอย่าง เขตตัวอย่าง',
                'availability' => json_encode(['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday']),
                'notes' => 'ยามรักษาความปลอดภัยที่มีประสบการณ์',
                'parent_id' => $parentId,
                'pay_per_hour' => rand(200, 500),
                'ot_pay_per_day' => rand(0, 200),
            ]);
        }

        // 4. สร้าง Users สำหรับ Clients (4-5 รายการ)
        $this->command->info('Creating Client Users...');
        $clientUsers = [];
        $clientUserData = [
            ['name' => 'บริษัท ตัวอย่าง จำกัด', 'email' => 'client1@example.com', 'phone_number' => '021234567'],
            ['name' => 'ห้างสรรพสินค้า ABC', 'email' => 'client2@example.com', 'phone_number' => '022345678'],
            ['name' => 'โรงแรม XYZ', 'email' => 'client3@example.com', 'phone_number' => '023456789'],
            ['name' => 'สำนักงาน DEF', 'email' => 'client4@example.com', 'phone_number' => '024567890'],
            ['name' => 'ศูนย์การค้า GHI', 'email' => 'client5@example.com', 'phone_number' => '025678901'],
        ];

        // ดึง role สำหรับ client
        $clientRole = Role::where('name', 'client')->where('parent_id', $parentId)->first();
        
        foreach ($clientUserData as $index => $userData) {
            $clientUser = User::create([
                'name' => $userData['name'],
                'email' => $userData['email'],
                'password' => Hash::make('123456'),
                'type' => 'client',
                'lang' => 'thai',
                'email_verified_at' => now(),
                'profile' => 'avatar.jpg',
                'phone_number' => $userData['phone_number'],
                'parent_id' => $parentId,
            ]);
            
            // Assign role ถ้ามี
            if ($clientRole) {
                $clientUser->assignRole($clientRole);
            }
            
            $clientUsers[] = $clientUser;
        }

        // 5. สร้าง Clients (4-5 รายการ)
        $this->command->info('Creating Clients...');
        $clients = [];
        foreach ($clientUsers as $index => $clientUser) {
            $clients[] = Client::create([
                'user_id' => $clientUser->id,
                'client_id' => $index + 1,
                'address' => '123 ถนนตัวอย่าง แขวงตัวอย่าง เขตตัวอย่าง กรุงเทพมหานคร 10000',
                'contract_start_date' => Carbon::now()->subMonths(rand(1, 6))->format('Y-m-d'),
                'contract_end_date' => Carbon::now()->addMonths(rand(6, 12))->format('Y-m-d'),
                'contract_status' => ['Pending', 'Runing', 'Completed'][rand(0, 2)],
                'contract_notes' => 'สัญญาบริการรักษาความปลอดภัย',
                'parent_id' => $parentId,
            ]);
        }

        // 6. สร้าง Client Locations (4-5 รายการต่อ Client)
        $this->command->info('Creating Client Locations...');
        $locations = [];
        $locationNames = ['ประตูหลัก', 'ประตูหลัง', 'ลานจอดรถ', 'อาคาร A', 'อาคาร B'];
        foreach ($clients as $client) {
            foreach (array_slice($locationNames, 0, rand(2, 4)) as $locationName) {
                $locations[] = ClientLocation::create([
                    'client_id' => $client->id,
                    'site_name' => $locationName,
                    'location' => $client->address . ' - ' . $locationName,
                    'site_instruction' => 'คำแนะนำสำหรับสถานที่ ' . $locationName,
                ]);
            }
        }

        // 7. สร้าง Duty Time Types (4-5 รายการ)
        $this->command->info('Creating Duty Time Types...');
        $dutyTimeTypes = [];
        $dutyTypeNames = ['กะเช้า', 'กะบ่าย', 'กะดึก', 'กะเต็มเวลา', 'กะพิเศษ'];
        foreach ($dutyTypeNames as $typeName) {
            $dutyTimeTypes[] = DutyTimeType::create([
                'type' => $typeName,
                'parent_id' => $parentId,
            ]);
        }

        // 8. สร้าง Duty Times (4-5 รายการ)
        $this->command->info('Creating Duty Times...');
        $dutyTimes = [];
        $dutyTimeData = [
            ['title' => 'กะเช้า 08:00-16:00', 'average_hour_per_day' => 8],
            ['title' => 'กะบ่าย 16:00-00:00', 'average_hour_per_day' => 8],
            ['title' => 'กะดึก 00:00-08:00', 'average_hour_per_day' => 8],
            ['title' => 'กะเต็มเวลา 08:00-20:00', 'average_hour_per_day' => 12],
            ['title' => 'กะพิเศษ ตามตาราง', 'average_hour_per_day' => 6],
        ];

        foreach ($dutyTimeData as $dutyData) {
            $dutyTimes[] = DutyTime::create([
                'title' => $dutyData['title'],
                'company' => $owner->name,
                'average_hour_per_day' => $dutyData['average_hour_per_day'],
                'parent_id' => $parentId,
                'notes' => 'ตารางเวลาประจำ',
            ]);
        }

        // 9. สร้าง Schedulings (4-5 รายการ)
        $this->command->info('Creating Schedulings...');
        $schedulings = [];
        for ($i = 0; $i < 5; $i++) {
            $guard = $guards[rand(0, count($guards) - 1)];
            $client = $clients[rand(0, count($clients) - 1)];
            $location = $client->location()->first();
            $dutyTime = $dutyTimes[rand(0, count($dutyTimes) - 1)];

            $schedulings[] = Scheduling::create([
                'guard_id' => $guard->user_id,
                'start_date' => Carbon::now()->addDays(rand(1, 30))->format('Y-m-d'),
                'end_date' => Carbon::now()->addDays(rand(31, 60))->format('Y-m-d'),
                'client' => $client->user_id,
                'location' => $location ? $location->id : null,
                'duty_time' => $dutyTime->id,
                'notes' => 'กำหนดการประจำ',
                'parent_id' => $parentId,
            ]);
        }

        // 10. สร้าง Incidents (4-5 รายการ)
        $this->command->info('Creating Incidents...');
        $incidents = [];
        for ($i = 0; $i < 5; $i++) {
            $client = $clients[rand(0, count($clients) - 1)];
            $guard = $guards[rand(0, count($guards) - 1)];

            $incidents[] = Incident::create([
                'name' => 'ผู้ต้องสงสัย ' . ($i + 1),
                'client_id' => $client->user_id,
                'reporter_institution_name' => 'หน่วยงานรายงาน ' . ($i + 1),
                'reporter_address' => '123 ถนนรายงาน',
                'reporter_phone_number' => '02' . rand(1000000, 9999999),
                'incident_location' => $client->address,
                'date_time' => Carbon::now()->subDays(rand(1, 30))->format('Y-m-d H:i:s'),
                'guard_id' => $guard->user_id,
                'age' => rand(20, 60),
                'gender' => rand(0, 1) == 0 ? 'Male' : 'Female',
                'phone_number' => '08' . rand(10000000, 99999999),
                'incident_no' => 'INC-' . str_pad($i + 1, 4, '0', STR_PAD_LEFT),
                'incident_occurred_reason' => 'เหตุการณ์ที่เกิดขึ้น',
                'incident_occurred_place' => 'สถานที่เกิดเหตุ',
                'occupation' => 'อาชีพ',
                'injury_or_damage_note' => 'บันทึกการบาดเจ็บหรือความเสียหาย',
                'conversion_with_person' => 'การสนทนากับบุคคล',
                'parent_id' => $parentId,
            ]);
        }

        // 11. สร้าง Leaves (4-5 รายการ)
        $this->command->info('Creating Leaves...');
        $leaves = [];
        for ($i = 0; $i < 5; $i++) {
            $guard = $guards[rand(0, count($guards) - 1)];

            $leaves[] = Leave::create([
                'guard_id' => $guard->user_id,
                'start_date' => Carbon::now()->addDays(rand(1, 30))->format('Y-m-d'),
                'end_date' => Carbon::now()->addDays(rand(31, 35))->format('Y-m-d'),
                'reason' => ['ลาป่วย', 'ลากิจ', 'ลาพักผ่อน', 'ลาคลอด', 'ลาอื่นๆ'][rand(0, 4)],
                'status' => ['Pending', 'Approve', 'Reject'][rand(0, 2)],
                'parent_id' => $parentId,
            ]);
        }

        // 12. สร้าง Attendances (4-5 รายการ)
        $this->command->info('Creating Attendances...');
        $attendances = [];
        for ($i = 0; $i < 5; $i++) {
            $guard = $guards[rand(0, count($guards) - 1)];
            $client = $clients[rand(0, count($clients) - 1)];
            $location = $client->location()->first();

            $attendances[] = Attendance::create([
                'guard_id' => $guard->user_id,
                'client' => $client->user_id,
                'location' => $location ? $location->id : null,
                'date' => Carbon::now()->subDays(rand(1, 30))->format('Y-m-d'),
                'start_time' => Carbon::now()->setTime(8, 0)->format('H:i:s'),
                'end_time' => Carbon::now()->setTime(16, 0)->format('H:i:s'),
                'notes' => 'บันทึกการเข้างาน',
                'parent_id' => $parentId,
            ]);
        }

        // 13. สร้าง Expenses (4-5 รายการ)
        $this->command->info('Creating Expenses...');
        $expenses = [];
        $expenseTitles = ['ค่าเดินทาง', 'ค่าอาหาร', 'ค่าน้ำมัน', 'ค่าซ่อมแซม', 'ค่าใช้จ่ายอื่นๆ'];
        foreach ($expenseTitles as $title) {
            $expenses[] = Expense::create([
                'title' => $title,
                'date' => Carbon::now()->subDays(rand(1, 30))->format('Y-m-d'),
                'amount' => rand(500, 5000),
                'notes' => 'บันทึกค่าใช้จ่าย',
                'parent_id' => $parentId,
            ]);
        }

        // 14. สร้าง Guard Trainings (4-5 รายการ)
        $this->command->info('Creating Guard Trainings...');
        $trainings = [];
        $trainingTitles = ['การฝึกอบรมพื้นฐาน', 'การฝึกอบรมขั้นสูง', 'การฝึกอบรมการปฐมพยาบาล', 'การฝึกอบรมการดับเพลิง', 'การฝึกอบรมการจัดการเหตุการณ์'];
        for ($i = 0; $i < 5; $i++) {
            $guard = $guards[rand(0, count($guards) - 1)];

            $trainings[] = GuardTraining::create([
                'user_id' => $guard->user_id,
                'title' => $trainingTitles[$i],
                'start_date' => Carbon::now()->addDays(rand(1, 30))->format('Y-m-d'),
                'end_date' => Carbon::now()->addDays(rand(31, 35))->format('Y-m-d'),
                'status' => ['complete', 'incomplete', 'running'][rand(0, 2)],
            ]);
        }

        // 15. สร้าง Guard Arms (4-5 รายการ)
        $this->command->info('Creating Guard Arms...');
        $arms = [];
        $armTitles = ['ปืนพก', 'กระบอง', 'สเปรย์พริกไทย', 'ไฟฉาย', 'วิทยุสื่อสาร'];
        for ($i = 0; $i < 5; $i++) {
            $guard = $guards[rand(0, count($guards) - 1)];

            $arms[] = GuardArms::create([
                'user_id' => $guard->user_id,
                'title' => $armTitles[$i],
                'start_date' => Carbon::now()->subMonths(rand(1, 12))->format('Y-m-d'),
                'end_date' => Carbon::now()->addMonths(rand(6, 24))->format('Y-m-d'),
            ]);
        }

        // 16. สร้าง Contracts (4-5 รายการ)
        $this->command->info('Creating Contracts...');
        $contracts = [];
        foreach ($clientUsers as $clientUser) {
            $contracts[] = Contract::create([
                'user_id' => $clientUser->id,
                'contract' => 'สัญญาบริการรักษาความปลอดภัยสำหรับ ' . $clientUser->name,
                'parent_id' => $parentId,
            ]);
        }

        // 17. สร้าง Complainants (4-5 รายการ)
        $this->command->info('Creating Complainants...');
        $complainants = [];
        for ($i = 0; $i < 5; $i++) {
            $reportedBy = $clientUsers[rand(0, count($clientUsers) - 1)];
            $against = $guardUsers[rand(0, count($guardUsers) - 1)];

            $complainants[] = complainant::create([
                'reported_by_id' => $reportedBy->id,
                'against_id' => $against->id,
                'title' => 'เรื่องร้องเรียน ' . ($i + 1),
                'description' => 'รายละเอียดเรื่องร้องเรียน',
                'priority' => ['low', 'medium', 'high'][rand(0, 2)],
                'status' => ['pending', 'in_progress', 'resolved', 'closed'][rand(0, 3)],
                'parent_id' => $parentId,
            ]);
        }

        // 18. สร้าง Invoices (4-5 รายการ)
        $this->command->info('Creating Invoices...');
        $invoices = [];
        foreach ($clients as $index => $client) {
            $invoices[] = Invoice::create([
                'invoice_prefix_id' => $index + 1,
                'client_id' => $client->user_id,
                'invoice_date' => Carbon::now()->subDays(rand(1, 30))->format('Y-m-d'),
                'due_date' => Carbon::now()->addDays(rand(1, 30))->format('Y-m-d'),
                'notes' => 'หมายเหตุใบแจ้งหนี้',
                'parent_id' => $parentId,
            ]);
        }

        // 19. สร้าง Invoice Items (หลายรายการต่อ Invoice)
        $this->command->info('Creating Invoice Items...');
        $descriptions = ['ค่าบริการรักษาความปลอดภัย', 'ค่าอุปกรณ์', 'ค่าเดินทาง', 'ค่าบริการพิเศษ'];
        foreach ($invoices as $invoice) {
            $client = Client::where('user_id', $invoice->client_id)->first();
            $clientLocation = $client ? $client->location()->first() : null;
            
            foreach (array_slice($descriptions, 0, rand(2, 4)) as $description) {
                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'site_id' => $clientLocation ? $clientLocation->id : null,
                    'description' => $description,
                    'amount' => rand(10000, 100000),
                ]);
            }
        }

        // 20. สร้าง Invoice Payments (หลายรายการต่อ Invoice)
        $this->command->info('Creating Invoice Payments...');
        foreach ($invoices as $invoice) {
            if (rand(0, 1) == 1) {
                InvoicePayment::create([
                    'user_id' => $invoice->client_id,
                    'invoice_id' => $invoice->id,
                    'amount' => rand(5000, 50000),
                    'payment_date' => Carbon::now()->subDays(rand(1, 30))->format('Y-m-d'),
                    'payment_status' => 'success',
                    'payment_type' => ['bank', 'cash', 'upi', 'cheque'][rand(0, 3)],
                    'notes' => 'บันทึกการชำระเงิน',
                    'parent_id' => $parentId,
                ]);
            }
        }

        // 21. สร้าง PayRolls (4-5 รายการ)
        $this->command->info('Creating PayRolls...');
        $payrolls = [];
        for ($i = 0; $i < 5; $i++) {
            $guard = $guards[rand(0, count($guards) - 1)];

            $payrolls[] = PayRoll::create([
                'payroll_id' => $i + 1,
                'date_type' => 'monthly',
                'salary_month' => Carbon::now()->subMonths(rand(1, 6))->format('Y-m'),
                'start_date' => Carbon::now()->subMonths(rand(1, 6))->startOfMonth()->format('Y-m-d'),
                'end_date' => Carbon::now()->subMonths(rand(1, 6))->endOfMonth()->format('Y-m-d'),
                'guard_id' => $guard->user_id,
                'salary' => rand(15000, 50000),
                'status' => ['Unpaid', 'Paid'][rand(0, 1)],
                'parent_id' => $parentId,
            ]);
        }

        // 22. สร้าง Contacts (4-5 รายการ)
        $this->command->info('Creating Contacts...');
        $contactSubjects = ['สอบถามข้อมูล', 'ขอใบเสนอราคา', 'แจ้งปัญหา', 'ขอความช่วยเหลือ', 'ข้อเสนอแนะ'];
        foreach ($contactSubjects as $subject) {
            Contact::create([
                'name' => 'ผู้ติดต่อ ' . rand(1, 100),
                'email' => 'contact' . rand(1, 100) . '@example.com',
                'contact_number' => '08' . rand(10000000, 99999999),
                'subject' => $subject,
                'message' => 'ข้อความติดต่อ',
                'parent_id' => $parentId,
            ]);
        }

        // เรียกใช้ NewPermission() เพื่อให้แน่ใจว่า permissions ถูก assign ให้กับ roles ทั้งหมด
        $this->command->info('Assigning permissions to all roles...');
        NewPermission();
        
        // ตรวจสอบและแสดงข้อมูล permissions ที่ถูก assign ให้กับแต่ละ role
        $this->command->info('Verifying permissions assignment...');
        $roles = Role::where('parent_id', $parentId)->orWhere('parent_id', 0)->get();
        foreach ($roles as $role) {
            $permissionCount = $role->permissions()->count();
            $this->command->info("  - Role '{$role->name}' has {$permissionCount} permissions");
        }

        $this->command->info('Sample data created successfully!');
    }
}

