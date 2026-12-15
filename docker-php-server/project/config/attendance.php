<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Late arrival grace (minutes) — fallback only
    |--------------------------------------------------------------------------
    |
    | ใช้เมื่อไม่มี late_notify / absent_notify จาก general_setting_shift_notifications
    | (หรือ general_settings ผ่าน GeneralSettingShiftNotification::getNotifyTimesForDutyTime)
    | เช็คอินช้ากว่า time_start ของกะเกินจำนวนนาทีนี้จึงถือว่ามาสาย
    |
    */

    'late_grace_minutes' => (int) env('ATTENDANCE_LATE_GRACE_MINUTES', 6),

    /*
    |--------------------------------------------------------------------------
    | Guard mobile — clock-in before shift start (minutes)
    |--------------------------------------------------------------------------
    |
    | API schedules สำหรับ รปภ. จะแสดงกะปัจจุบันเมื่ออยู่ในช่วงกะ หรือไม่เกิน N นาทีก่อน from_time (ค่าเริ่มต้น 60 = 1 ชม.)
    | (ให้ปุ่มลงเวลาเข้างานบนแอปเปิดได้ก่อนเวลาเข้างานตามที่ตั้งค่า)
    |
    */

    'guard_check_in_early_minutes' => (int) env('GUARD_CHECK_IN_EARLY_MINUTES', 60),

];
