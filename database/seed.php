<?php
declare(strict_types=1);
require __DIR__ . '/../bootstrap/app.php';
if (PHP_SAPI !== 'cli') { exit(1); }
if (env('DB_DATABASE', 'nexora_db') !== 'nexora_db') {
    fwrite(STDERR, "Seeding requires the dedicated nexora_db database.\n");
    exit(1);
}
$counts = [
    'roles'=>7,'permissions'=>4,'role_permissions'=>8,'departments'=>6,'users'=>650,'employees'=>150,'customers'=>500,
    'product_categories'=>10,'products'=>80,'orders'=>1000,'order_items'=>2500,'invoices'=>1000,'invoice_items'=>2500,
    'support_ticket_categories'=>4,'support_tickets'=>300,'ticket_replies'=>600,'ticket_attachments'=>0,'document_categories'=>3,
    'documents'=>50,'document_permissions'=>300,'announcements'=>25,'news_articles'=>20,'contact_enquiries'=>30,
    'leave_requests'=>150,'employee_tasks'=>200,'job_listings'=>10,'job_applications'=>50,'it_assets'=>200,
    'expense_records'=>60,'maintenance_records'=>100,'notifications'=>200,'login_attempts'=>0,'audit_logs'=>2000,'application_settings'=>1
];
if (($argv[1] ?? '') === '--counts') {
    foreach ($counts as $table => $expected) {
        printf("%-28s %5d (seed target %d)\n", $table, scalar("SELECT COUNT(*) FROM $table"), $expected);
    }
    exit;
}
if ((int) scalar('SELECT COUNT(*) FROM users') !== 0) {
    fwrite(STDERR, "This database already has accounts. Use --counts to inspect it.\n");
    exit(1);
}
$createdFiles = [];
$localPasswords = [];
function sampleFile(string $label,string $text): array {
    global $createdFiles;
    $key = bin2hex(random_bytes(24));
    $path = ROOT . '/storage/uploads/' . $key;
    if (file_put_contents($path, $text . PHP_EOL, LOCK_EX) === false) {
        throw new RuntimeException('Unable to write fictional sample.');
    }
    $createdFiles[] = $path;
    return ['original_name'=>$label . '.txt','storage_key'=>$key];
}
function syntheticName(int $i): string {
    $first = ['Aina','Haziq','Nurul','Afiq','Siti','Amir','Wei Jian','Jia Yi','Hui Ling','Wen Kit','Kavitha','Arjun','Priya','Harith','Mei Xin','Nadia','Shalini','Farah','Rayyan','Xin Yi','Azlan','Nabil','Yusra','Devan','Jasmine','Han Ying'];
    $last = ['Rahman','Iskandar','Tan','Lim','Ong','Nair','Raj','Abdullah','Hassan','Low','Wong','Chandran','Yusof','Aziz','Ravi','Yap','Kumar','Ibrahim','Salleh','Goh','Hamid','Lee','Hashim','Ng','Pillai'];
    return $first[$i % count($first)] . ' ' . $last[intdiv($i,count($first)) % count($last)];
}
$directory = ROOT . '/storage/uploads';
if (!is_dir($directory) && !mkdir($directory,0750,true)) {
    throw new RuntimeException('Unable to prepare sample uploads.');
}
try {
    transaction(function () use (&$localPasswords,$counts) {
        $roles = array_column(rows('SELECT id,code FROM roles'),'id','code');
        $staff = $clients = $users = [];
        $aliases = ['manager','employee','hr','finance','it','admin','customer'];
        $unusable = password_hash(bin2hex(random_bytes(32)),PASSWORD_DEFAULT);
        for ($i=0;$i<650;$i++) {
            $code = $i<7 ? $aliases[$i] : ($i<151 ? 'employee' : 'customer');
            $email = ($i<7 ? $code : ($code === 'employee' ? 'staff' : 'client') . '.' . $i) . '@nexora.example';
            $hash = $unusable;
            if ($i<7) {
                $password = bin2hex(random_bytes(16));
                $localPasswords[$email] = $password;
                $hash = password_hash($password,PASSWORD_DEFAULT);
            }
            $name = syntheticName($i);
            $userId = insert('users',['role_id'=>$roles[$code],'name'=>$name,'email'=>$email,'password_hash'=>$hash]);
            $users[] = $userId;
            if ($code === 'customer') {
                $clients[] = ['id'=>insert('customers',['user_id'=>$userId,'company'=>['Meranti','Bayu','Tanjung','Seri','Kencana'][$i%5].' '.['Commerce','Works','Supply','Office Group','Logistics'][intdiv($i,5)%5].' '.sprintf('%03d',$i),'phone'=>'03-0000-'.sprintf('%04d',$i),'address'=>($i%80+1).' Jalan Rekaan, 50000 Kuala Lumpur']),'user'=>$userId,'name'=>$name];
            } else {
                $department = match($code) {'manager','employee'=>1,'hr'=>2,'finance'=>3,'it'=>4,'admin'=>6};
                if ($i>=7) { $department = $i%6+1; }
                $staff[] = ['id'=>insert('employees',['user_id'=>$userId,'department_id'=>$department,'manager_id'=>($code==='manager' || $department!==1) ? null : $staff[0]['id'],'staff_no'=>sprintf('NX-%04d',$i+1),'position'=>match($code){'manager'=>'Operations Manager','hr'=>'People Operations Officer','finance'=>'Billing Officer','it'=>'IT Support Engineer','admin'=>'Platform Administrator',default=>['Service Coordinator','Systems Analyst','Operations Associate'][$i%3]},'extension'=>(string)(2000+$i)]),'user'=>$userId,'department'=>$department];
            }
        }
        $categories = [
            'Workstations'=>['Aster Workstation','16 GB DDR5 · 512 GB NVMe'],
            'Laptops'=>['Kestrel Business Notebook','14-inch display · USB-C charging'],
            'Network switches'=>['Straits Managed Switch','24 gigabit ports · VLAN support'],
            'Wireless'=>['Canopy Access Point','Dual band Wi-Fi 6 · PoE'],
            'Servers'=>['Summit Rack Server','1U chassis · dual network ports'],
            'Storage'=>['Vault NAS','Four drive bays · snapshot support'],
            'Power protection'=>['Continuity UPS','Line interactive · AVR'],
            'Print equipment'=>['Pressline Office Printer','Duplex monochrome · network printing'],
            'Accessories'=>['LinkDesk Dock','USB-C · dual display outputs'],
            'Software'=>['Orbit Endpoint Licence','Annual device subscription · central console']
        ];
        $products = [];
        foreach ($categories as $name => [$model,$spec]) {
            $category = insert('product_categories',['name'=>$name,'description'=>$name . ' for managed business environments.']);
            for ($j=0;$j<8;$j++) {
                $number = count($products)+1;
                $price = 150 + 43*$number + ($j*19.90);
                $product = $model . ' ' . ['Core','Plus','Pro','Edge','Team','Branch','Studio','Enterprise'][$j];
                $id = insert('products',['category_id'=>$category,'sku'=>sprintf('NX-%04d',$number),'name'=>$product,'description'=>$name.' for branch and office deployments.','specifications'=>$spec."\nIncludes deployment notes and one year of fictional business support.",'price'=>$price,'stock'=>$j===7 ? 0 : 20+$number%65,'featured'=>$j===0 && $category<=3 ? 1 : 0]);
                $products[] = ['id'=>$id,'name'=>$product,'price'=>$price];
            }
        }
        for ($i=0;$i<1000;$i++) {
            $client = $clients[$i%500];
            $stamp = date('Y-m-d H:i:s',strtotime('-'.($i%240).' days'));
            $status = ['Processing','Shipped','Delivered','Delivered','Pending','Cancelled'][$i%6];
            $items = [];
            $total = 0;
            for ($j=0,$size=2+$i%2;$j<$size;$j++) {
                $product = $products[($i+$j*13)%80];
                $quantity = ($i+$j)%5+1;
                $items[] = ['product_id'=>$product['id'],'description'=>$product['name'],'quantity'=>$quantity,'unit_price'=>$product['price']];
                $total += $quantity*$product['price'];
            }
            $address = scalar('SELECT address FROM customers WHERE id=?',[$client['id']]);
            $order = insert('orders',['customer_id'=>$client['id'],'reference'=>sprintf('NX-S-%05d',$i+1),'status'=>$status,'total'=>$total,'delivery_address'=>$address,'created_at'=>$stamp]);
            $invoice = insert('invoices',['order_id'=>$order,'number'=>sprintf('INV-S-%05d',$i+1),'billing_name'=>$client['name'],'billing_address'=>$address,'total'=>$total,'payment_status'=>$status==='Cancelled'?'Void':($status==='Delivered'?'Paid':'Outstanding'),'due_date'=>date('Y-m-d',strtotime($stamp.' +30 days')),'created_at'=>$stamp]);
            foreach ($items as $item) {
                insert('order_items',['order_id'=>$order]+$item);
                unset($item['product_id']);
                insert('invoice_items',['invoice_id'=>$invoice]+$item);
            }
        }
        for ($i=0;$i<300;$i++) {
            $internal = $i%3===0;
            $requester = $internal ? $staff[$i%150]['user'] : $clients[(intdiv($i,3)*2+$i%3-1)%500]['user'];
            $ticket = insert('support_tickets',['requester_id'=>$requester,'category_id'=>$internal?4:($i%3+1),'assigned_to'=>$staff[4]['user'],'channel'=>$internal?'Internal':'Customer','priority'=>['Low','Medium','High','Critical'][$i%4],
                'subject'=>($internal?'Device enrolment for new workstation':'Delivery and service follow-up').' #'.($i+1),'description'=>'Please review the service history and advise on the next available appointment.','status'=>['Open','In Progress','Pending Customer','Resolved','Closed'][$i%5]]);
            insert('ticket_replies',['ticket_id'=>$ticket,'user_id'=>$staff[4]['user'],'body'=>'We have reviewed the request and added it to the next service window.']);
            insert('ticket_replies',['ticket_id'=>$ticket,'user_id'=>$requester,'body'=>'Thank you. Our team can make the equipment available in the morning.']);
        }
        $titles = ['Employee handbook','IT acceptable use policy','Leave request notes','Finance approval form','Expense claim form','Purchase request form','Maintenance schedule','Business continuity procedure','Branch onboarding checklist','Asset return procedure'];
        for ($i=0;$i<50;$i++) {
            $title = $titles[$i%10] . ' · ' . ['Head office','Northern region','Southern region','East coast','Central region'][intdiv($i,10)];
            $file = sampleFile('nexora-document-'.($i+1),"$title\n\nFictional internal document. Record the date, responsible department, approver and next review date before filing the sample.");
            $id = insert('documents',['category_id'=>$i%3+1,'title'=>$title,'description'=>'Internal guidance and record keeping for the named office.']+$file);
            foreach ($roles as $code=>$role) {
                if ($code!=='customer') { insert('document_permissions',['document_id'=>$id,'role_id'=>$role]); }
            }
        }
        for ($i=0;$i<25;$i++) {
            insert('announcements',['title'=>['Service desk hours','Scheduled maintenance','Operations briefing','Equipment refresh','Quarterly review'][$i%5].' · Update '.($i+1),'body'=>'The service team has published this update for the next operating cycle. Contact your account or department lead for schedule details.','audience'=>['Customer','Employee','All'][$i%3]]);
        }
        $newsTopics = ['Preparing a new branch network','Planning backups for file services','Managing endpoint refresh cycles','What to include in a cloud migration plan','How to schedule a maintenance window'];
        $regions = ['Kuala Lumpur','Penang','Johor','Selangor'];
        for ($i=0;$i<20;$i++) {
            $title = $newsTopics[$i%5] . ' · ' . $regions[intdiv($i,5)];
            insert('news_articles',['slug'=>'service-brief-'.($i+1),'title'=>$title,'category'=>['Technology','Company news','Product updates','Maintenance'][$i%4],'summary'=>'Practical guidance from the Nexora service delivery team.','body'=>"Nexora’s field team in ".$regions[intdiv($i,5)]." has published a short operational brief for growing teams.\n\nIdentify the service owner, agree a maintenance window and document a rollback point before making changes. After the window, confirm that the affected department can use the service as expected.",'published_on'=>date('Y-m-d',strtotime('-'.($i*7+1).' days'))]);
        }
        for ($i=0;$i<150;$i++) {
            $date = date('Y-m-d',strtotime('+'.($i%45+1).' days'));
            insert('leave_requests',['employee_id'=>$staff[$i]['id'],'type'=>['Annual','Personal','Other'][$i%3],'starts_on'=>$date,'ends_on'=>$date,'reason'=>'Personal commitments. Coverage coordinated with the team.','status'=>'Pending']);
        }
        for ($i=0;$i<200;$i++) {
            insert('employee_tasks',['employee_id'=>$staff[$i%150]['id'],'title'=>['Review service handover','Verify asset register','Update operating checklist','Confirm service window'][$i%4].' · '.($i+1),'description'=>'Review the associated records and confirm the update with the service owner.','due_date'=>date('Y-m-d',strtotime('+'.($i%30+1).' days')),'priority'=>['Low','Medium','High'][$i%3],'status'=>$i%4===0?'Completed':'Pending']);
            insert('notifications',['user_id'=>$i%2===0?$staff[$i%150]['user']:$clients[$i%500]['user'],'body'=>$i%2===0?'Review your work queue for the upcoming service cycle.':'Your account now has a service or billing update.']);
        }
        $jobs = [];
        foreach (['Service Coordinator','HR Operations Associate','Billing Analyst','Network Engineer','Client Success Executive','Technology Consultant','Operations Planner','Talent Coordinator','Finance Assistant','Desktop Support Engineer'] as $i=>$title) {
            $jobs[] = insert('job_listings',['department_id'=>$i%6+1,'title'=>$title,'description'=>'Kuala Lumpur · Full time. Coordinate business operations and keep service records up to date. Applicants should be comfortable working with portal data and department leads.']);
        }
        for ($i=0;$i<50;$i++) {
            $name = syntheticName(350+$i);
            $resume = sampleFile('sample-resume-'.($i+1),"$name\nFictional resume\nSelected experience: coordinated service delivery, maintained project records and prepared weekly reporting.");
            insert('job_applications',['job_id'=>$jobs[$i%10],'name'=>$name,'email'=>'applicant.'.$i.'@nexora.example','cover_note'=>'I would like to join the Nexora delivery team and bring my experience in operational coordination.']+$resume);
        }
        for ($i=0;$i<200;$i++) {
            $owner = $staff[$i%150];
            $purchased = date('Y-m-d',strtotime('-'.($i%400+120).' days'));
            $asset = insert('it_assets',['asset_no'=>sprintf('AST-%04d',$i+1),'hostname'=>sprintf('nx-endpoint-%03d',$i+1),'category'=>['Desktop','Laptop','Server','Printer','Network switch','Firewall','Wireless access point'][$i%7],
                'os'=>['Windows','Windows','Ubuntu','Embedded firmware','Switch firmware','Appliance firmware','Embedded firmware'][$i%7],
                'employee_id'=>$owner['id'],'department_id'=>$owner['department'],'ip_address'=>'192.0.2.'.($i+1),'purchased_on'=>$purchased,'warranty_until'=>date('Y-m-d',strtotime($purchased.' +3 years')),'status'=>$i%13===0?'In service review':'Assigned']);
            if ($i<100) {
                insert('maintenance_records',['asset_id'=>$asset,'serviced_on'=>date('Y-m-d',strtotime('-'.($i%90).' days')),'summary'=>'Quarterly inventory and maintenance check completed.','diagnostic_result'=>'Simulated result: interface inventory consistent with the asset record.']);
            }
        }
        for ($i=0;$i<60;$i++) {
            insert('expense_records',['reference'=>'EXP-S-'.($i+1),'employee_id'=>$staff[$i]['id'],'amount'=>48.50+17*$i,
                'incurred_on'=>date('Y-m-d',strtotime('-'.($i+1).' days')),'description'=>'Fictional business travel and site delivery expense.',
                'status'=>['Submitted','Approved','Reimbursed','Rejected'][$i%4]]);
        }
        for ($i=0;$i<30;$i++) {
            insert('contact_enquiries',['name'=>syntheticName(420+$i),'company'=>'Meranti Trading Unit '.($i+1),'email'=>'enquiry.'.$i.'@nexora.example','phone'=>'03-0000-'.sprintf('%04d',8000+$i),'subject'=>'Branch connectivity consultation','message'=>'Please advise on standard connectivity options for a small distribution site.']);
        }
        for ($i=0;$i<2000;$i++) {
            insert('audit_logs',['user_id'=>$users[$i%650],'event'=>'seed_activity','source_ip'=>'198.51.100.'.($i%200+1),'request_id'=>sprintf('sample-%07d',$i),'resource'=>'fictional-record','action'=>'fixture','result'=>'sample','created_at'=>date('Y-m-d H:i:s',strtotime('-'.$i.' minutes'))]);
        }
        foreach ($counts as $table=>$expected) {
            $actual = (int) scalar("SELECT COUNT(*) FROM $table");
            if ($actual !== $expected) { throw new RuntimeException("$table: expected $expected records, found $actual."); }
            printf("%-28s %5d\n",$table,$actual);
        }
    });
} catch (Throwable $error) {
    foreach ($createdFiles as $file) { @unlink($file); }
    throw $error;
}
echo "\nGenerated local credentials. Store these privately; --counts does not regenerate them.\n";
foreach ($localPasswords as $email=>$password) { echo "$email $password\n"; }

