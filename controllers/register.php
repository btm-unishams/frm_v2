<?php
if (!defined('FRM_V2')) {
    http_response_code(403);
    exit('Forbidden');
}

function frm_v2_register_handler($handler, $route)
{
    frm_v2_session_forget('user');

    $data = frm_v2_register_default_data($handler, $route);

    try {
        $data['nationalities'] = frm_v2_register_nationalities();
        $data['prefixes'] = frm_v2_register_prefixes();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!frm_v2_csrf_verify()) {
                $data['err'] = frm_v2_t('Invalid request token. Please try again.');
            } elseif (isset($_POST['btnCheck'])) {
                $data = frm_v2_register_process_check($data);
            } elseif (isset($_POST['btnRegister'])) {
                $data = frm_v2_register_process_submit($data);
            }
        }
    } catch (Exception $e) {
        frm_v2_log_error('Registration page failed.', array(
            'error' => $e->getMessage()
        ));
        $data['err'] = frm_v2_t('Registration could not be loaded. Please try again later.');
    }

    frm_v2_response_view('auth/register', $data);
}

function frm_v2_register_default_data($handler, $route)
{
    return array(
        'title' => isset($handler['title']) ? $handler['title'] : 'Register',
        'route' => $route,
        'err' => isset($_GET['err']) ? frm_v2_t('You have entered an invalid password') : '',
        'msg' => '',
        'show_form' => false,
        'show_verify' => true,
        'account_exists' => false,
        'ic' => '',
        'old' => array(),
        'nationalities' => array(),
        'prefixes' => array()
    );
}

function frm_v2_register_process_check($data)
{
    $ic = isset($_POST['txtCheckIc']) ? trim((string) $_POST['txtCheckIc']) : '';
    $data['ic'] = $ic;

    if ($ic === '') {
        $data['err'] = frm_v2_t('IC/Passport Number is required.');
        return $data;
    }

    $pdo = frm_v2_pdo('kuin_app');

    $bio = frm_v2_register_find_bio_by_ic($pdo, $ic);
    $idMohon = ($bio && isset($bio['id_mohon'])) ? $bio['id_mohon'] : '';
    $login = frm_v2_register_find_login($pdo, $ic, $idMohon);

    if ($bio || $login) {
        $data['account_exists'] = true;
        $name = ($bio && isset($bio['name'])) ? $bio['name'] : '';
        $loginId = ($login && isset($login['id_pengguna'])) ? $login['id_pengguna'] : '';

        $data['msg'] = frm_v2_language() === 'en'
            ? 'IC/Passport Number already exists. Applicant Name: ' . $name . '. Username: ' . $loginId . '.'
            : 'Nombor KP/Pasport sudah wujud. Nama pemohon: ' . $name . '. ID pengguna: ' . $loginId . '.';
        $data['show_form'] = false;
        $data['show_verify'] = true;
        return $data;
    }

    $data['show_form'] = true;
    $data['show_verify'] = false;
    return $data;
}

function frm_v2_register_process_submit($data)
{
    $old = array(
        'txtIc' => isset($_POST['txtIc']) ? trim((string) $_POST['txtIc']) : '',
        'txtName' => isset($_POST['txtName']) ? trim((string) $_POST['txtName']) : '',
        'txtEmail' => isset($_POST['txtEmail']) ? trim((string) $_POST['txtEmail']) : '',
        'selPrefix' => isset($_POST['selPrefix']) ? trim((string) $_POST['selPrefix']) : '',
        'txtPhone' => isset($_POST['txtPhone']) ? trim((string) $_POST['txtPhone']) : '',
        'citizen_status' => isset($_POST['citizen_status']) ? trim((string) $_POST['citizen_status']) : ''
    );

    $password = isset($_POST['txtPwd']) ? (string) $_POST['txtPwd'] : '';
    $passwordConfirm = isset($_POST['txtPwd2']) ? (string) $_POST['txtPwd2'] : '';

    $data['old'] = $old;
    $data['ic'] = $old['txtIc'];
    $data['show_form'] = true;
    $data['show_verify'] = false;

    $errors = frm_v2_register_validate($old, $password, $passwordConfirm);

    if (count($errors) > 0) {
        $data['err'] = implode(' ', $errors);
        return $data;
    }

    $pdo = frm_v2_pdo('kuin_app');
    $lockAcquired = false;

    try {
        $lockAcquired = frm_v2_register_acquire_id_lock($pdo);

        if (!$lockAcquired) {
            throw new Exception('Registration ID lock could not be acquired.');
        }

        $pdo->beginTransaction();

        if (frm_v2_register_find_bio_by_ic($pdo, $old['txtIc'])) {
            $pdo->rollBack();
            $data['err'] = frm_v2_t('IC Number / Passport already exist');
            return $data;
        }

        if (frm_v2_register_find_login($pdo, $old['txtIc'], '')) {
            $pdo->rollBack();
            $data['err'] = frm_v2_t('Login ID already exist');
            return $data;
        }

        if (frm_v2_register_find_active_by_ic($pdo, $old['txtIc'])) {
            $existingLogin = frm_v2_register_find_active_login_by_ic($pdo, $old['txtIc']);
            $pdo->rollBack();

            $loginId = ($existingLogin && isset($existingLogin['id_pengguna'])) ? $existingLogin['id_pengguna'] : $old['txtIc'];
            frm_v2_response_redirect('index.php?route=login&newuser=' . rawurlencode($loginId));
        }

        $idMohon = frm_v2_register_next_id_mohon($pdo);
        $dateTime = date('Y-m-d H:i:s');
        $mobile = frm_v2_register_normalize_phone($old['selPrefix'], $old['txtPhone']);

        frm_v2_register_insert_login($pdo, $idMohon, $old['txtIc'], $password, $dateTime);
        frm_v2_register_insert_bio($pdo, $idMohon, $old, $mobile, $dateTime);

        $pdo->commit();

        frm_v2_response_redirect('index.php?route=login&newuser=' . rawurlencode($old['txtIc']));
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        frm_v2_log_error('Registration submit failed.', array(
            'ic' => $old['txtIc'],
            'error' => $e->getMessage()
        ));

        $data['err'] = frm_v2_t('Registration could not be completed. Please try again later.');
        return $data;
    } finally {
        if ($lockAcquired) {
            frm_v2_register_release_id_lock($pdo);
        }
    }
}

function frm_v2_register_validate($old, $password, $passwordConfirm)
{
    $errors = frm_v2_validate_required($old, array(
        'txtIc' => 'IC/Passport Number',
        'txtName' => 'Name',
        'txtEmail' => 'Email',
        'selPrefix' => 'Country Code',
        'txtPhone' => 'Phone Number',
        'citizen_status' => 'Citizen Status'
    ));

    if ($password === '') {
        $errors['txtPwd'] = frm_v2_t('Password is required.');
    } elseif (strlen($password) < 6) {
        $errors['txtPwd'] = frm_v2_t('Password must be at least six characters.');
    }

    if ($passwordConfirm === '') {
        $errors['txtPwd2'] = frm_v2_t('Password confirmation is required.');
    } elseif ($password !== $passwordConfirm) {
        $errors['txtPwd2'] = frm_v2_t('Password confirmation must match password.');
    }

    if ($old['txtEmail'] !== '' && !frm_v2_validate_email($old['txtEmail'])) {
        $errors['txtEmail'] = frm_v2_t('Invalid email address.');
    }

    if ($old['txtPhone'] !== '' && !preg_match('/^[0-9]+$/', $old['txtPhone'])) {
        $errors['txtPhone'] = frm_v2_t('Phone Number must contain numbers only.');
    }

    return $errors;
}

function frm_v2_register_nationalities()
{
    $pdo = frm_v2_pdo('kuinselect');
    $stmt = $pdo->prepare('SELECT idwarga, warga_BM, warga_BI FROM select_nationality ORDER BY idwarga');
    $stmt->execute();
    return $stmt->fetchAll();
}

function frm_v2_register_prefixes()
{
    $pdo = frm_v2_pdo('kuinselect');
    $stmt = $pdo->prepare('SELECT negara_nama, prefix FROM negara WHERE prefix IS NOT NULL ORDER BY negara_nama');
    $stmt->execute();
    return $stmt->fetchAll();
}

function frm_v2_register_find_bio_by_ic($pdo, $ic)
{
    $stmt = $pdo->prepare('SELECT id_mohon, name, ic FROM iform_bio WHERE ic = :ic LIMIT 1');
    $stmt->execute(array(':ic' => $ic));
    $row = $stmt->fetch();
    return $row ? $row : false;
}

function frm_v2_register_find_login($pdo, $loginId, $idMohon)
{
    if ($idMohon !== '') {
        $stmt = $pdo->prepare(
            'SELECT id_mohon, id_pengguna
             FROM iform_login
             WHERE id_pengguna = :login_id
             OR id_mohon = :id_mohon
             LIMIT 1'
        );
        $stmt->execute(array(
            ':login_id' => $loginId,
            ':id_mohon' => $idMohon
        ));
    } else {
        $stmt = $pdo->prepare(
            'SELECT id_mohon, id_pengguna
             FROM iform_login
             WHERE id_pengguna = :login_id
             LIMIT 1'
        );
        $stmt->execute(array(':login_id' => $loginId));
    }

    $row = $stmt->fetch();
    return $row ? $row : false;
}

function frm_v2_register_find_active_by_ic($pdo, $ic)
{
    $stmt = $pdo->prepare('SELECT id_mohon FROM iform_bio WHERE ic = :ic AND aktif = :aktif LIMIT 1');
    $stmt->execute(array(
        ':ic' => $ic,
        ':aktif' => '1'
    ));
    $row = $stmt->fetch();
    return $row ? $row : false;
}

function frm_v2_register_find_active_login_by_ic($pdo, $ic)
{
    $stmt = $pdo->prepare(
        'SELECT l.id_pengguna
         FROM iform_login l
         INNER JOIN iform_bio b ON l.id_mohon = b.id_mohon
         WHERE b.ic = :ic
         AND b.aktif = :aktif
         LIMIT 1'
    );
    $stmt->execute(array(
        ':ic' => $ic,
        ':aktif' => '1'
    ));
    $row = $stmt->fetch();
    return $row ? $row : false;
}

function frm_v2_register_acquire_id_lock($pdo)
{
    $stmt = $pdo->prepare('SELECT GET_LOCK(:lock_name, 10) AS lock_status');
    $stmt->execute(array(':lock_name' => 'frm_v2_register_id_mohon'));
    $row = $stmt->fetch();

    return $row && isset($row['lock_status']) && (string) $row['lock_status'] === '1';
}

function frm_v2_register_release_id_lock($pdo)
{
    try {
        $stmt = $pdo->prepare('SELECT RELEASE_LOCK(:lock_name)');
        $stmt->execute(array(':lock_name' => 'frm_v2_register_id_mohon'));
    } catch (Exception $e) {
        frm_v2_log_error('Registration ID lock release failed.', array(
            'error' => $e->getMessage()
        ));
    }
}

function frm_v2_register_next_id_mohon($pdo)
{
    $stmt = $pdo->prepare('SELECT MAX(id_daftar) AS id_daftar FROM iform_login');
    $stmt->execute();
    $row = $stmt->fetch();

    $lastId = ($row && isset($row['id_daftar'])) ? (int) $row['id_daftar'] : 0;
    return 'APP' . ($lastId + 1);
}

function frm_v2_register_normalize_phone($prefix, $phone)
{
    if ($prefix === '+60' && $phone !== '') {
        if (substr($phone, 0, 1) === '0') {
            return substr($phone, 1);
        }
    }

    return $phone;
}

function frm_v2_register_insert_login($pdo, $idMohon, $ic, $password, $dateTime)
{
    $stmt = $pdo->prepare(
        'INSERT INTO iform_login (id_mohon, id_pengguna, kt_laluan, dt_add)
         VALUES (:id_mohon, :id_pengguna, :kt_laluan, :dt_add)'
    );
    $stmt->execute(array(
        ':id_mohon' => $idMohon,
        ':id_pengguna' => $ic,
        ':kt_laluan' => $password,
        ':dt_add' => $dateTime
    ));
}

function frm_v2_register_insert_bio($pdo, $idMohon, $old, $mobile, $dateTime)
{
    $stmt = $pdo->prepare(
        'INSERT INTO iform_bio
            (sirimohon, id_mohon, ic, name, nationality, email, mobile, user_add, dt_add, status_mohon)
         VALUES
            (:sirimohon, :id_mohon, :ic, :name, :nationality, :email, :mobile, :user_add, :dt_add, :status_mohon)'
    );
    $stmt->execute(array(
        ':sirimohon' => 'NEW_' . $idMohon,
        ':id_mohon' => $idMohon,
        ':ic' => $old['txtIc'],
        ':name' => $old['txtName'],
        ':nationality' => $old['citizen_status'],
        ':email' => $old['txtEmail'],
        ':mobile' => $mobile,
        ':user_add' => $old['txtIc'],
        ':dt_add' => $dateTime,
        ':status_mohon' => 'INC'
    ));
}
