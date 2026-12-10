<?php
function login(string $mode,string $method): void {
    $url = match ($mode) {'customer'=>'/login','employee'=>'/employee/login','admin'=>'/admin/login'};
    $title = ucfirst($mode) . ' login';
    if ($method === 'POST') {
        $address = email();
        $password = required('password');
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $denied = (int) scalar("SELECT COUNT(*) FROM login_attempts WHERE successful=0 AND (email=? OR source_ip=?) AND created_at > CURRENT_TIMESTAMP - INTERVAL 10 MINUTE",[$address,$ip]);
        if ($denied >= 15) { throw new DomainException('Too many sign-in attempts. Try again in ten minutes.'); }
        $account = row('SELECT u.*,r.code FROM users u JOIN roles r ON r.id=u.role_id WHERE u.email=?',[$address]);
        $allowed = $account && match($mode) {
            'customer'=>$account['code']==='customer',
            'admin'=>$account['code']==='admin',
            default=>!in_array($account['code'],['customer','admin'],true)
        };
        $verified = password_verify($password,$account['password_hash'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.');
        $success = $verified && $allowed && $account['status']==='Active';
        insert('login_attempts',['email'=>$address,'source_ip'=>$ip,'successful'=>(int) $success]);
        if (!$success) {
            audit('login_failed','account','login','denied');
            throw new DomainException('Unable to sign in with those details.');
        }
        session_regenerate_id(true);
        $_SESSION = ['uid'=>(int) $account['id'],'credential'=>hash('sha256',$account['password_hash']),'last_seen'=>time()];
        audit('login_success','account','login');
        redirect(area(['role'=>$account['code']]));
    }
    $registration = $mode === 'customer' ? '<p class="spaced">New to Nexora? <a href="/register">Create a customer account</a>.</p>' : '';
    layout($title,heading('Account access',$title,'Sign in with the email address associated with your account.') . '<div class="container section">' .
        form($url,field('Email address','email','email').field('Password','password','password'),'Sign in') . $registration . '</div>');
}
function newPassword(string $field): string {
    $password = required($field,72);
    if (strlen($password)<12) { throw new DomainException('Use a password between 12 and 72 bytes.'); }
    return password_hash($password,PASSWORD_DEFAULT);
}
function register(string $method): void {
    if ($method === 'POST') {
        $address = email();
        $name = required('name');
        $hash = newPassword('password');
        $customer = ['company'=>required('company'),'phone'=>input('phone',255),'address'=>required('address',3000)];
        try {
            $id = transaction(function () use ($address,$name,$hash,$customer) {
                $role = scalar("SELECT id FROM roles WHERE code='customer'");
                $id = insert('users',['role_id'=>$role,'email'=>$address,'name'=>$name,'password_hash'=>$hash]);
                insert('customers',['user_id'=>$id]+$customer);
                return $id;
            });
        } catch (PDOException $error) {
            if (($error->errorInfo[1] ?? 0) === 1062) { throw new DomainException('Registration could not be completed with that email address.'); }
            throw $error;
        }
        audit('registration','account','create','success',$id);
        redirect('/login','Customer account created. Sign in to continue.');
    }
    layout('Create a customer account',heading('Client portal','Create a customer account','Manage equipment orders, invoices and support requests.') . '<div class="container section">' .
        form('/register',field('Full name','name').field('Company','company').field('Email','email','email').field('Telephone','phone','tel','',false).field('Delivery address','address','textarea').field('Password (minimum 12 characters)','password','password'),'Create account') . '</div>');
}
function profile(string $method): void {
    $user = actor() ?? redirect('/login');
    $customer = $user['role']==='customer' ? row('SELECT * FROM customers WHERE user_id=?',[$user['id']]) : null;
    if ($method === 'POST') {
        if (input('intent',30)==='password') {
            if (!password_verify(required('current_password'),$user['password_hash'])) {
                throw new DomainException('The current password is incorrect.');
            }
            $hash = newPassword('new_password');
            $updated = query('UPDATE users SET password_hash=? WHERE id=? AND BINARY password_hash=?',[$hash,$user['id'],$user['password_hash']]);
            if ($updated->rowCount() !== 1) { throw new DomainException('Your credentials changed. Sign in and try again.'); }
            session_regenerate_id(true);
            $_SESSION['credential'] = hash('sha256',$hash);
            audit('password_changed','account','update');
            redirect('/profile','Password changed.');
        }
        transaction(function () use ($user,$customer) {
            query('UPDATE users SET name=? WHERE id=?',[required('name'),$user['id']]);
            if ($customer) {
                query('UPDATE customers SET company=?,phone=?,address=? WHERE id=?',[required('company'),input('phone',255),required('address',3000),$customer['id']]);
            }
        });
        audit('profile_updated','account','update');
        redirect('/profile','Profile updated.');
    }
    $fields = field('Full name','name','text',$user['name']);
    if ($customer) { $fields .= field('Company','company','text',$customer['company']).field('Telephone','phone','tel',$customer['phone'],false).field('Delivery address','address','textarea',$customer['address']); }
    $activity = rows('SELECT successful,created_at FROM login_attempts WHERE email=? ORDER BY id DESC LIMIT 15',[$user['email']]);
    foreach ($activity as &$entry) { $entry['successful']=$entry['successful']?'Signed in':'Failed'; }
    unset($entry);
    layout('Account settings','<div class="panel"><h2>Profile</h2><p>'.e($user['email']).' · '.e($user['status']).'</p>' .
       form('/profile',$fields,'Save profile') . '</div><div class="panel spaced"><h2>Change password</h2>' .
       form('/profile','<input type="hidden" name="intent" value="password">'.field('Current password','current_password','password').field('New password','new_password','password'),'Change password') .
       '</div><div class="panel spaced"><h2>Sign-in history</h2>'.table($activity,['created_at'=>'Time','successful'=>'Result']).'</div>',portalNav($user));
}

