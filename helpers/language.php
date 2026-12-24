<?php
if (!defined('FRM_V2')) { http_response_code(403); exit('Forbidden'); }

function frm_v2_language()
{
    return isset($_SESSION['welcome_lang']) && $_SESSION['welcome_lang'] === 'en' ? 'en' : 'bm';
}

function frm_v2_t($text)
{
    if (frm_v2_language() === 'en') { return $text; }
    static $translations = array(
        'Register'=>'Daftar akaun', 'Login'=>'Log masuk', 'Login ID'=>'ID pengguna',
        'Password'=>'Kata laluan', 'Password Confirmation'=>'Pengesahan kata laluan',
        'IC/Passport Number'=>'Nombor KP/Pasport', 'Check IC/Passport Number'=>'Semak nombor KP/Pasport',
        'Name'=>'Nama', 'Email'=>'E-mel', 'Mobile Number'=>'Nombor telefon bimbit',
        'Country Code'=>'Kod negara', 'Citizen Status'=>'Status kewarganegaraan',
        'Select'=>'Sila pilih', 'Back'=>'Kembali', 'Reset'=>'Set semula', 'Next'=>'Seterusnya',
        'Minimum 6 characters'=>'Minimum 6 aksara', 'Same as above'=>'Sama seperti di atas',
        'First time applicant?'=>'Pemohon baharu?', 'Click here to register'=>'Daftar akaun di sini',
        'Forgot password? Password reset will be implemented in a later phase.'=>'Terlupa kata laluan? Fungsi tetapan semula kata laluan belum tersedia.',
        'Check application result will be implemented in the status phase.'=>'Fungsi semakan keputusan permohonan belum tersedia.',
        'IC Number'=>'Nombor KP', 'Dashboard'=>'Halaman utama', 'Logout'=>'Log keluar',
        'Applicant Name'=>'Nama pemohon', 'Application ID'=>'ID permohonan', 'Intake'=>'Sesi kemasukan',
        'Intake Selection'=>'Pilihan sesi kemasukan', 'Biodata'=>'Biodata', 'Programme'=>'Program pengajian',
        'Programme Choice'=>'Pilihan program', 'Education'=>'Maklumat Akademik', 'Attachment'=>'Lampiran',
        'Declaration'=>'Pengakuan', 'Survey'=>'Soal selidik', 'Language'=>'Bahasa',
        'Application Status'=>'Status permohonan', 'Offer Acceptance'=>'Penerimaan tawaran',
        'Open Programmes'=>'Program yang dibuka', 'Apply'=>'Mohon', '[Applied]'=>'[Telah dimohon]',
        'Choose an open intake and programme. If your previous intake has ended, a new application will be created and your application history will be retained.'=>'Pilih sesi kemasukan dan program yang dibuka. Jika sesi terdahulu telah tamat, permohonan baharu akan diwujudkan dan sejarah permohonan anda dikekalkan.',
        'You have an application whose intake has not ended, or its closing date could not be verified. Continue your application or contact admin to check the intake.'=>'Anda mempunyai permohonan bagi sesi yang belum tamat, atau tarikh tutupnya tidak dapat disahkan. Teruskan permohonan anda atau hubungi pentadbir untuk semakan sesi.',
        'Please choose one available intake to continue your application. After an intake is assigned, changes must be handled by admin.'=>'Sila pilih sesi kemasukan untuk meneruskan permohonan. Sebarang perubahan selepas pemilihan perlu diuruskan oleh pentadbir.',
        'Your application already has an assigned intake. Please contact admin if the intake needs to be changed.'=>'Sesi kemasukan telah ditetapkan untuk permohonan anda. Sila hubungi pentadbir untuk menukarnya.',
        'No active intake is currently available.'=>'Tiada sesi kemasukan aktif buat masa ini.',
        'Please select an intake before continuing.'=>'Sila pilih sesi kemasukan sebelum meneruskan.',
        'Confirm intake selection?'=>'Sahkan pilihan sesi kemasukan?',
        'Dashboard status and application progress logic has not been migrated yet.'=>'Paparan status dan kemajuan permohonan belum tersedia.',
        'Page Not Found'=>'Halaman tidak ditemui', 'Server Error'=>'Ralat sistem',
        'Route not found.'=>'Halaman tidak ditemui.',
        'The request could not be completed. Please try again later.'=>'Permintaan tidak dapat diselesaikan. Sila cuba lagi kemudian.',
        'Bachelor Programme Application System v2'=>'Sistem Permohonan Kemasukan',
        'This v2 route is reserved for a future phase. No business logic has been migrated yet.'=>'Halaman ini masih dalam pembangunan.',
        'Invalid request token. Please try again.'=>'Sesi permintaan tidak sah. Sila cuba lagi.',
        'Registration could not be loaded. Please try again later.'=>'Pendaftaran tidak dapat dimuatkan. Sila cuba lagi kemudian.',
        'Registration could not be completed. Please try again later.'=>'Pendaftaran tidak dapat diselesaikan. Sila cuba lagi kemudian.',
        'You have entered an invalid password'=>'Kata laluan yang dimasukkan tidak sah',
        'IC/Passport Number is required.'=>'Nombor KP/Pasport diperlukan.',
        'IC Number / Passport already exist'=>'Nombor KP/Pasport sudah wujud',
        'Login ID already exist'=>'ID pengguna sudah wujud',
        'Password is required.'=>'Kata laluan diperlukan.',
        'Password must be at least six characters.'=>'Kata laluan mestilah sekurang-kurangnya enam aksara.',
        'Password confirmation is required.'=>'Pengesahan kata laluan diperlukan.',
        'Password confirmation must match password.'=>'Pengesahan kata laluan mestilah sama dengan kata laluan.',
        'Invalid email address.'=>'Alamat e-mel tidak sah.',
        'Phone Number must contain numbers only.'=>'Nombor telefon mestilah mengandungi angka sahaja.',
        'Invalid Login ID or password. Please try again!'=>'ID pengguna atau kata laluan tidak sah. Sila cuba lagi!',
        'Login could not be completed. Please try again later.'=>'Log masuk tidak dapat diselesaikan. Sila cuba lagi kemudian.',
        'Profile information could not be loaded.'=>'Maklumat profil tidak dapat dimuatkan.',
        'Intake selection updated successfully.'=>'Pilihan sesi kemasukan berjaya dikemas kini.',
        'Intake information could not be loaded. Please try again later.'=>'Maklumat sesi kemasukan tidak dapat dimuatkan. Sila cuba lagi kemudian.'
    );
    return isset($translations[$text]) ? $translations[$text] : $text;
}

function frm_v2_language_url($language)
{
    // Preserve navigation context only; never put posted form data in URLs.
    $args = array();
    foreach (array('route', 'page', 'step', 'category', 'by', 'intake', 'programme') as $key) {
        if (isset($_GET[$key]) && is_string($_GET[$key])) { $args[$key] = $_GET[$key]; }
    }
    $args['lang'] = $language;
    return 'index.php?' . http_build_query($args);
}
