<?php
if (!is_string($path) || !in_array($method,['GET','POST'],true)) { abort(404); }
if ($method==='POST') { checkCsrf(); }

if ($path==='/login' || $path==='/employee/login' || $path==='/admin/login') {
    login(match($path) {'/login'=>'customer','/employee/login'=>'employee',default=>'admin'},$method);
} elseif ($path==='/register') {
    register($method);
} elseif ($path==='/logout' && $method==='POST') {
    if (actor()) { audit('logout','account','logout'); }
    $_SESSION=[];
    session_regenerate_id(true);
    redirect('/');
} elseif ($path==='/profile') {
    profile($method);
} elseif ($path==='/contact') {
    contact($method);
} elseif (preg_match('#^/careers(?:/([1-9][0-9]{0,9}))?$#D',$path,$matches)) {
    if ($method==='POST' && !isset($matches[1])) { abort(404); }
    careers(isset($matches[1])?(int)$matches[1]:null,$method);
} elseif (preg_match('#^/(customer|employee|admin)(?:/([a-z-]+))?(?:/([1-9][0-9]{0,9}))?(?:/(download))?$#D',$path,$matches)) {
    $section = $matches[2] ?? '';
    $id = !empty($matches[3])?(int)$matches[3]:null;
    $download = !empty($matches[4]);
    match($matches[1]) {
        'customer'=>customerPortal($section,$id,$download,$method),
        'employee'=>employeePortal($section,$id,$download,$method),
        'admin'=>adminPortal($section,$id,$download,$method)
    };
} elseif ($method!=='GET') {
    abort(404);
} elseif ($path==='/') {
    home();
} elseif ($path==='/contact/received') {
    layout('Enquiry received', heading('Contact','Enquiry received','Thanks for getting in touch. Your message has been sent to the Nexora team.') . '<div class="container section"><a class="btn btn-primary" href="/">Return home</a></div>');
} elseif (in_array($path,['/about','/faq','/privacy','/terms'],true)) {
    information(substr($path,1));
} elseif ($path==='/services') {
    layout('Services',heading('Solutions','Enterprise IT services','Support for your people, equipment and infrastructure.') . '<div class="container section">' . serviceTiles(SERVICES) . '</div>');
} elseif (preg_match('#^/services/([a-z-]+)$#D',$path,$matches)) {
    [$name,$description,$features] = SERVICES[$matches[1]] ?? abort(404);
    $body = '<section class="container section"><h2>What the service includes</h2><ul>';
    foreach (explode(';',$features) as $feature) { $body .= '<li>'.e($feature).'</li>'; }
    layout($name,heading('Enterprise services',$name,$description) . $body . '</ul><a class="btn btn-primary" href="/contact">Discuss your requirements</a></section>');
} elseif (preg_match('#^/products(?:/([1-9][0-9]{0,9}))?$#D',$path,$matches)) {
    catalogue(isset($matches[1])?(int)$matches[1]:null);
} elseif (preg_match('#^/news(?:/([a-z0-9-]+))?$#D',$path,$matches)) {
    news($matches[1]??null);
} else {
    abort(404);
}

