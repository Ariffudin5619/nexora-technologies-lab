<?php
function managementModules(): array {
    return [
        'users'=>['Users','users',['name'=>'Name','email'=>'Email','role_id'=>'Role','status'=>'Status'],[
            'name'=>'text','email'=>'email','role_id'=>'roles:label','status'=>['Active','Suspended']]],
        'roles'=>['Roles','roles',['label'=>'Role','code'=>'Code'],['label'=>'text','code'=>'static']],
        'employees'=>['Employees','employees',['staff_no'=>'Employee ID','position'=>'Position','department_id'=>'Department','status'=>'Status'],[
            'user_id'=>'users:email','department_id'=>'departments:name','manager_id'=>'employees:staff_no?','staff_no'=>'text','position'=>'text','extension'=>'text','status'=>['Active','Inactive'],'leave_balance'=>'int']],
        'customers'=>['Customers','customers',['company'=>'Company','phone'=>'Telephone','user_id'=>'Account'],[
            'user_id'=>'users:email','company'=>'text','phone'=>'text?','address'=>'textarea']],
        'departments'=>['Departments','departments',['name'=>'Name','description'=>'Description'],['name'=>'text','description'=>'textarea']],
        'products'=>['Products','products',['name'=>'Product','sku'=>'SKU','category_id'=>'Category','price'=>'Price (RM)','stock'=>'Stock'],[
            'name'=>'text','sku'=>'text','category_id'=>'product_categories:name','description'=>'textarea','specifications'=>'textarea','price'=>'money','stock'=>'int','featured'=>['0'=>'No','1'=>'Yes']]],
        'categories'=>['Product categories','product_categories',['name'=>'Category','description'=>'Description'],['name'=>'text','description'=>'textarea']],
        'orders'=>['Orders','orders',['reference'=>'Order','status'=>'Status','total'=>'Total (RM)','customer_id'=>'Customer'],['status'=>['Pending','Processing','Shipped','Delivered','Cancelled']]],
        'invoices'=>['Invoices','invoices',['number'=>'Invoice','billing_name'=>'Bill to','total'=>'Total (RM)','payment_status'=>'Payment'],[
            'billing_name'=>'text','billing_address'=>'textarea','due_date'=>'date','payment_status'=>['Outstanding','Paid','Void']]],
        'jobs'=>['Job listings','job_listings',['title'=>'Role','department_id'=>'Department','status'=>'Status'],['title'=>'text','department_id'=>'departments:name','description'=>'textarea','status'=>['Open','Closed']]],
        'applications'=>['Job applications','job_applications',['name'=>'Applicant','job_id'=>'Role','email'=>'Email','status'=>'Status'],['status'=>['Received','In review','Interview','Closed']]],
        'announcements'=>['Announcements','announcements',['title'=>'Announcement','audience'=>'Audience'],['title'=>'text','body'=>'textarea','audience'=>['All','Customer','Employee']]],
        'news'=>['News articles','news_articles',['title'=>'Title','category'=>'Category','published_on'=>'Publication date'],[
            'slug'=>'slug','title'=>'text','category'=>['Technology','Company news','Product updates','Maintenance'],'summary'=>'text','body'=>'textarea','published_on'=>'date']],
        'enquiries'=>['Contact enquiries','contact_enquiries',['subject'=>'Subject','company'=>'Company','email'=>'Email','status'=>'Status'],['status'=>['New','In review','Closed']]],
        'assets'=>['IT assets','it_assets',['asset_no'=>'Asset ID','hostname'=>'Hostname','category'=>'Device category','status'=>'Status'],[
            'asset_no'=>'text','hostname'=>'text','category'=>'text','os'=>'text','employee_id'=>'employees:staff_no','department_id'=>'departments:name','ip_address'=>'ip','purchased_on'=>'date','warranty_until'=>'date','status'=>['Assigned','In service review','Retired']]],
        'maintenance'=>['Maintenance records','maintenance_records',['asset_id'=>'Asset','serviced_on'=>'Service date','summary'=>'Summary'],[
            'asset_id'=>'it_assets:asset_no','serviced_on'=>'date','summary'=>'textarea','diagnostic_result'=>'textarea']],
        'expenses'=>['Expense records','expense_records',['reference'=>'Reference','employee_id'=>'Employee','amount'=>'Amount (RM)','status'=>'Status'],[
            'reference'=>'text','employee_id'=>'employees:staff_no','amount'=>'money','incurred_on'=>'date','description'=>'textarea','status'=>['Submitted','Approved','Reimbursed','Rejected']]],
        'tasks'=>['Task assignments','employee_tasks',['title'=>'Task','employee_id'=>'Employee','due_date'=>'Due','status'=>'Status'],[
            'employee_id'=>'employees:staff_no','title'=>'text','description'=>'textarea','due_date'=>'date','priority'=>['Low','Medium','High'],'status'=>['Pending','Completed']]],
        'audit'=>['Audit logs','audit_logs',['event'=>'Event','user_id'=>'User','resource'=>'Resource','action'=>'Action','result'=>'Result','created_at'=>'Time'],[]],
        'settings'=>['Application settings','application_settings',['setting_key'=>'Setting','setting_value'=>'Value'],['setting_value'=>'textarea']]
    ];
}
function adminPortal(string $section,?int $id,bool $download,string $method): void {
    $user=role('admin');
    if ($download && ($id===null || !in_array($section,['documents','applications','attachments'],true) || $method!=='GET')) { abort(404); }
    if ($section==='attachments' && $download) { ticketFile($user,$id,'',true); }
    if ($section==='tickets') { tickets($user,$id,$method,'',true); return; }
    if ($section==='documents') { adminDocuments($user,$id,$download,$method); return; }
    if ($section==='applications' && $download) { download(row('SELECT * FROM job_applications WHERE id=?',[$id])??abort(404)); }
    if ($section==='notifications' && $id===null) { notifications($user,$method); return; }
    $module=managementModules()[$section]??null;
    if ($module) {
        $mutable=in_array($section,['users','employees','customers','departments','products','categories','jobs','announcements','news','assets','maintenance','expenses','tasks'],true);
        recordModule($user,'/admin/'.$section,$module,$id,$method,$mutable);
        return;
    }
    if ($section!=='' || $id!==null || $method!=='GET') { abort(404); }
    $data=['Total users'=>scalar('SELECT COUNT(*) FROM users'),'Customers'=>scalar('SELECT COUNT(*) FROM customers'),
      'Employees'=>scalar('SELECT COUNT(*) FROM employees'),'Active accounts'=>scalar("SELECT COUNT(*) FROM users WHERE status='Active'"),
      'Open tickets'=>scalar("SELECT COUNT(*) FROM support_tickets WHERE status NOT IN ('Resolved','Closed')"),
      'Pending orders'=>scalar("SELECT COUNT(*) FROM orders WHERE status='Pending'"),
      'Current month revenue'=>money(scalar("SELECT COALESCE(SUM(total),0) FROM invoices WHERE payment_status='Paid' AND created_at>=DATE_FORMAT(CURRENT_DATE,'%Y-%m-01')")),
      'Outstanding invoices'=>money(scalar("SELECT COALESCE(SUM(total),0) FROM invoices WHERE payment_status='Outstanding'"))];
    $departments=array_column(rows('SELECT d.name,COUNT(e.id) AS total FROM departments d LEFT JOIN employees e ON e.department_id=d.id GROUP BY d.id,d.name ORDER BY d.name'),'total','name');
    $sales=array_column(rows("SELECT p.name,SUM(i.quantity) AS total FROM order_items i JOIN products p ON p.id=i.product_id JOIN orders o ON o.id=i.order_id WHERE o.status<>'Cancelled' GROUP BY p.id,p.name ORDER BY total DESC,p.id LIMIT 8"),'total','name');
    portal($user,'Administration overview',stats($data).'<div class="cards spaced">'.chart('Department distribution',$departments).chart('Units ordered by product',$sales).'</div>'.
        '<div class="panel spaced"><h2>Recent registrations</h2>'.table(rows('SELECT id,name,email,created_at FROM users ORDER BY created_at DESC,id DESC LIMIT 5'),['name'=>'Name','email'=>'Email','created_at'=>'Date'],fn($r)=>'/admin/users/'.$r['id']).'</div>'.
        '<div class="panel spaced"><h2>Recent sign-in activity</h2>'.table(rows("SELECT email,IF(successful,'Signed in','Failed') AS status,created_at FROM login_attempts ORDER BY id DESC LIMIT 8"),['email'=>'Account','status'=>'Status','created_at'=>'Date']).'</div>');
}
function fieldLabel(string $key): string { return ucfirst(str_replace('_',' ',preg_replace('/_id$/','',$key))); }
function choices(array|string $type): ?array {
    if (is_array($type)) {
        return array_is_list($type) && $type!==['No','Yes'] ? array_combine($type,$type) : $type;
    }
    if (str_contains($type,':')) {
        $nullable=str_ends_with($type,'?');
        [$table,$label]=explode(':',rtrim($type,'?'));
        return ($nullable?[''=>'None']:[])+options($table,$label);
    }
    return null;
}
function recordForm(string $table,array $fields,array $record=[],bool $admin=true): string {
    $html='';
    foreach ($fields as $name=>$type) {
        if ($type==='static' || (!$admin && $table==='employees' && $name==='user_id') || ($record && in_array($table,['employees','customers'],true) && $name==='user_id')) { continue; }
        $value=$record[$name]??'';
        $label=fieldLabel($name);
        $values=choices($type);
        if ($values!==null) {
            $html.=selectField($label,$name,$values,$value);
        } else {
            $html.=field($label,$name,match(rtrim($type,'?')) {'int'=>'number','money'=>'text','slug','ip'=>'text',default=>rtrim($type,'?')},$value,!str_ends_with($type,'?'));
        }
    }
    if ($table==='users' && !$record) { $html.=field('Initial password','password','password'); }
    if ($table==='roles' && $record && !in_array($record['code'],['customer','employee','admin'],true)) {
        $granted=array_column(rows('SELECT permission_id FROM role_permissions WHERE role_id=?',[$record['id']]),'permission_id');
        $html.='<fieldset><legend>Department permissions</legend>';
        foreach (options('permissions','label') as $id=>$label) {
            $html.='<label class="d-block"><input type="checkbox" name="permissions[]" value="'.e($id).'"'.(in_array($id,$granted)?' checked':'').'> '.e($label).'</label>';
        }
        $html.='</fieldset>';
    }
    return $html;
}
function recordData(string $table,array $fields,?array $record,bool $admin): array {
    $data=[];
    foreach ($fields as $name=>$type) {
        if ($type==='static' || ($record && in_array($table,['employees','customers'],true) && $name==='user_id')) { continue; }
        $values=choices($type);
        if ($values!==null) {
            $value=input($name,255);
            if (!array_key_exists($value,$values)) { throw new DomainException('Choose an available option for '.fieldLabel($name).'.'); }
            $data[$name]=$value===''?null:$value;
            continue;
        }
        $value=str_ends_with($type,'?')?input($name,255):required($name,$type==='textarea'?10000:255);
        $valid=match($type) {
            'email'=>filter_var($value,FILTER_VALIDATE_EMAIL),
            'int'=>filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>999999]])!==false,
            'money'=>preg_match('/\A\d{1,8}(?:\.\d{1,2})?\z/D',$value),
            'slug'=>preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/D',$value),
            'ip'=>filter_var($value,FILTER_VALIDATE_IP),
            'date'=>dateInput($name),
            default=>true
        };
        if (!$valid) { throw new DomainException('Enter a valid value for '.fieldLabel($name).'.'); }
        $data[$name]=$value;
    }
    if ($table==='users') {
        $code=scalar('SELECT code FROM roles WHERE id=?',[$data['role_id']]);
        if ($record && (($record['id']===$_SESSION['uid'] && ($code!=='admin' || $data['status']!=='Active')) ||
             (($code==='customer')!==($record['role_id']==scalar("SELECT id FROM roles WHERE code='customer'"))))) {
            throw new DomainException('This role or status change conflicts with the account profile.');
        }
        if (!$record) { $data['password_hash']=newPassword('password'); }
    }
    if ($table==='employees' && isset($data['manager_id']) && $record && $data['manager_id']==$record['id']) {
        throw new DomainException('An employee cannot report to themselves.');
    }
    if (isset($data['user_id']) && in_array($table,['employees','customers'],true)) {
        $role=scalar('SELECT r.code FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=?',[$data['user_id']]);
        if (!$role || (($table==='customers')!==($role==='customer'))) { throw new DomainException('Choose an account with the corresponding role.'); }
    }
    if ($table==='it_assets' && ($data['warranty_until'] < $data['purchased_on'] ||
        (int)scalar('SELECT department_id FROM employees WHERE id=?',[$data['employee_id']]) !== (int)$data['department_id'])) {
        throw new DomainException('Check the warranty date and the assigned employee’s department.');
    }
    return $data;
}
function recordModule(array $user,string $url,array $module,?int $id,string $method,bool $mutable): void {
    [$title,$table,$columns,$fields]=$module;
    $admin=$user['role']==='admin';
    $record=$id===null?null:(row("SELECT * FROM $table WHERE id=?",[$id])??abort(404));
    if ($method==='POST') {
        if (!$fields || ($id===null && !$mutable)) { abort(403); }
        if (input('intent')==='delete') {
            if (!$mutable || $id===null || ($table==='users' && $id===$user['id'])) { abort(403); }
            try { query("DELETE FROM $table WHERE id=?",[$id]); }
            catch (PDOException $error) {
                if (($error->errorInfo[1]??null)===1451) { throw new DomainException('Related records still depend on this entry.'); }
                throw $error;
            }
            audit('management_delete',$table.':'.$id,'delete');
            redirect($url,'Record deleted.');
        }
        $data=recordData($table,$fields,$record,$admin);
        try {
            $saved=transaction(function () use ($table,$id,$data,$record) {
                if ($id===null) {
                    return insert($table,$data);
                }
                $order = null;
                if ($table==='invoices') {
                    $order=row('SELECT id,status,customer_id FROM orders WHERE id=? FOR UPDATE',[$record['order_id']]);
                    if ($order && $order['status']==='Cancelled' && $data['payment_status']!=='Void') {
                        throw new DomainException('A cancelled order requires a void invoice.');
                    }
                }
                $locked=row("SELECT * FROM $table WHERE id=? FOR UPDATE",[$id])??abort(404);
                if ($table==='orders') { updateOrder($locked,$data['status']); return $id; }
                if ($table==='invoices' && $locked['payment_status']!==$data['payment_status']) {
                    $owner=scalar('SELECT user_id FROM customers WHERE id=?',[$order['customer_id']]);
                    notify((int)$owner,'Invoice '.$locked['number'].' is now '.$data['payment_status'].'.');
                }
                if ($data) {
                    $sets=implode('=?, ',array_keys($data)).'=?';
                    query("UPDATE $table SET $sets WHERE id=?",array_merge(array_values($data),[$id]));
                }
                if ($table==='roles' && !in_array($record['code'],['customer','employee','admin'],true)) {
                    $items=$_POST['permissions']??[];
                    $allowed=options('permissions','label');
                    if (!is_array($items)) { throw new DomainException('Choose valid department permissions.'); }
                    query('DELETE FROM role_permissions WHERE role_id=?',[$id]);
                    $seen=[];
                    foreach ($items as $permission) {
                        if (!is_string($permission) || !isset($allowed[$permission])) { throw new DomainException('Choose valid department permissions.'); }
                        if (!isset($seen[$permission])) { insert('role_permissions',['role_id'=>$id,'permission_id'=>$permission]); }
                        $seen[$permission]=true;
                    }
                }
                return $id;
            });
        } catch (PDOException $error) {
            if (in_array($error->errorInfo[1]??null,[1062,1452],true)) { throw new DomainException('A unique value is already in use or a related record has changed.'); }
            throw $error;
        }
        audit($table==='roles'?'permissions_changed':'management_saved',$table.':'.$saved,$id===null?'create':'update');
        redirect($url.'/'.$saved,'Record saved.');
    }
    if ($record) {
        $body='<p><a href="'.e($url).'">Back to '.e(strtolower($title)).'</a></p><div class="panel"><dl class="detail-list">';
        foreach ($record as $key=>$value) {
            if (in_array($key,['password_hash','storage_key'],true)) { continue; }
            $body.='<dt>'.e($columns[$key]??fieldLabel($key)).'</dt><dd class="text-block">'.e($value??'—').'</dd>';
        }
        $body.='</dl>';
        if ($table==='orders' || $table==='invoices') {
            [$items,$fk]=$table==='orders'?['order_items','order_id']:['invoice_items','invoice_id'];
            $body.='<h2>Line items</h2>'.table(rows("SELECT description,quantity,unit_price FROM $items WHERE $fk=? ORDER BY id",[$id]),['description'=>'Item','quantity'=>'Quantity','unit_price'=>'Unit price (RM)']);
        }
        if ($table==='it_assets') {
            $body.='<h2>Maintenance history</h2>'.table(rows('SELECT serviced_on,summary,diagnostic_result FROM maintenance_records WHERE asset_id=? ORDER BY serviced_on DESC',[$id]),['serviced_on'=>'Date','summary'=>'Service','diagnostic_result'=>'Diagnostics']);
        }
        if ($table==='job_applications') { $body.='<p><a href="'.e($url.'/'.$id.'/download').'">Download sample resume</a></p>'; }
        if ($fields) { $body.=form($url.'/'.$id,recordForm($table,$fields,$record,$admin),'Save changes'); }
        if ($mutable && !($table==='users' && $id===$user['id'])) {
            $body.='<div class="spaced">'.form($url.'/'.$id,'<input type="hidden" name="intent" value="delete">','Delete record',false,'Permanently delete this record?').'</div>';
        }
        portal($user,$title.' · Record '.$id,$body.'</div>');
        return;
    }
    $searchColumns=array_keys($columns);
    $params=array_fill(0,count($searchColumns),'%'.searchTerm().'%');
    $where=' FROM '.$table.' WHERE ('.implode(' LIKE ? OR ',$searchColumns).' LIKE ?)';
    $offset=(pageNumber()-1)*15;
    $records=rows('SELECT id,'.implode(',',$searchColumns).$where.' ORDER BY id DESC LIMIT 15 OFFSET '.$offset,$params);
    foreach ($fields as $key=>$type) {
        if (is_string($type) && str_contains($type,':') && isset($columns[$key])) {
            $names=choices($type);
            foreach ($records as &$r) { $r[$key]=$names[$r[$key]]??$r[$key]; }
            unset($r);
        }
    }
    $body=searchForm($title).table($records,$columns,fn($r)=>$url.'/'.$r['id']).pagination((int)scalar('SELECT COUNT(*)'.$where,$params),15);
    if ($mutable) { $body.='<details class="panel spaced"><summary>Add record</summary>'.form($url,recordForm($table,$fields,[],$admin),'Create record').'</details>'; }
    portal($user,$title,$body);
}
function updateOrder(array $order,string $status): void {
    $old=$order['status'];
    if ($old===$status) { return; }
    $transitions=['Pending'=>['Processing','Cancelled'],'Processing'=>['Shipped','Cancelled'],'Shipped'=>['Delivered'],'Delivered'=>[],'Cancelled'=>[]];
    if (!in_array($status,$transitions[$old]??[],true)) { throw new DomainException('That order status transition is unavailable.'); }
    $id=$order['id'];
    if ($status==='Cancelled') {
        $invoice=row('SELECT id,payment_status FROM invoices WHERE order_id=? FOR UPDATE',[$id]);
        if ($invoice && $invoice['payment_status']==='Paid') { throw new DomainException('A paid invoice requires a billing review before cancellation.'); }
        if (str_starts_with($order['reference'],'NX-') && !str_starts_with($order['reference'],'NX-S-')) {
            foreach (rows('SELECT product_id,quantity FROM order_items WHERE order_id=? ORDER BY product_id',[$id]) as $item) {
                query('UPDATE products SET stock=stock+? WHERE id=?',[$item['quantity'],$item['product_id']]);
            }
        }
        if ($invoice) { query("UPDATE invoices SET payment_status='Void' WHERE id=?",[$invoice['id']]); }
    }
    query('UPDATE orders SET status=? WHERE id=?',[$status,$id]);
    $owner=scalar('SELECT user_id FROM customers WHERE id=?',[$order['customer_id']]);
    notify((int)$owner,'Order '.$order['reference'].' is now '.$status.'.');
}
function adminDocuments(array $user,?int $id,bool $download,string $method): void {
    $record=$id===null?null:(row('SELECT * FROM documents WHERE id=?',[$id])??abort(404));
    if ($download) { download($record); }
    $categories=options('document_categories','name');
    $roles=array_column(rows("SELECT id,label FROM roles WHERE code<>'customer' ORDER BY label"),'label','id');
    if ($method==='POST') {
        if ($record && input('intent')==='delete') {
            $deleted=transaction(function () use ($id) {
                $file=row('SELECT original_name,storage_key FROM documents WHERE id=? FOR UPDATE',[$id]);
                query('DELETE FROM document_permissions WHERE document_id=?',[$id]);
                query('DELETE FROM documents WHERE id=?',[$id]);
                return $file;
            });
            discardUpload($deleted);
            audit('document_deleted','document:'.$id,'delete');
            redirect('/admin/documents','Document deleted.');
        }
        $category=(int)required('category_id');
        $grants=$_POST['roles']??[];
        if (!isset($categories[$category]) || !is_array($grants)) { throw new DomainException('Choose a category and valid roles.'); }
        $desired=[];
        foreach ($grants as $grant) {
            if (!is_string($grant) || !isset($roles[$grant])) { throw new DomainException('Choose valid roles.'); }
            $desired[$grant]=true;
        }
        $data=['category_id'=>$category,'title'=>required('title'),'description'=>required('description',10000)];
        $file=upload('document');
        if (!$record && !$file) { throw new DomainException('Choose a sample document.'); }
        $oldFile=null;
        try {
            $saved=transaction(function () use ($id,$data,$file,$desired,&$oldFile) {
                if ($id===null) { $id=insert('documents',$data+$file); }
                else {
                    $oldFile=row('SELECT original_name,storage_key FROM documents WHERE id=? FOR UPDATE',[$id]);
                    if (!$oldFile) { throw new DomainException('This document is no longer available.'); }
                    $values=$data+($file??[]);
                    $sets=implode('=?, ',array_keys($values)).'=?';
                    query('UPDATE documents SET '.$sets.' WHERE id=?',array_merge(array_values($values),[$id]));
                    query('DELETE FROM document_permissions WHERE document_id=?',[$id]);
                }
                foreach (array_keys($desired) as $role) { insert('document_permissions',['document_id'=>$id,'role_id'=>$role]); }
                return $id;
            });
        } catch (Throwable $error) { discardUpload($file); throw $error; }
        if ($file && $oldFile) { discardUpload($oldFile); }
        audit($file?'document_upload':'document_permissions_changed','document:'.$saved,$record?'update':'create');
        redirect('/admin/documents/'.$saved,'Document saved.');
    }
    $granted=$id===null?[]:array_column(rows('SELECT role_id FROM document_permissions WHERE document_id=?',[$id]),'role_id');
    $fields=selectField('Category','category_id',$categories,$record['category_id']??'').field('Title','title','text',$record['title']??'').field('Description','description','textarea',$record['description']??'').field('Sample document','document','file','',$id===null).'<fieldset><legend>Allowed employee roles</legend>';
    foreach ($roles as $role=>$label) {
        $fields.='<label class="d-block"><input type="checkbox" name="roles[]" value="'.e($role).'"'.(in_array($role,$granted)?' checked':'').'> '.e($label).'</label>';
    }
    $fields.='</fieldset>';
    if ($record) {
        $url='/admin/documents/'.$id;
        portal($user,$record['title'],'<div class="panel"><p><a href="'.$url.'/download">'.e($record['original_name']).'</a></p>'.form($url,$fields,'Save document',true).'<div class="spaced">'.form($url,'<input type="hidden" name="intent" value="delete">','Delete document',false,'Delete this document?').'</div></div>');
        return;
    }
    $params=['%'.searchTerm().'%'];
    $offset=(pageNumber()-1)*15;
    $where=' FROM documents d JOIN document_categories c ON c.id=d.category_id WHERE d.title LIKE ?';
    portal($user,'Document management',searchForm('Document title').table(rows('SELECT d.id,d.title,c.name AS category,d.original_name'.$where.' ORDER BY d.id DESC LIMIT 15 OFFSET '.$offset,$params),['title'=>'Title','category'=>'Category','original_name'=>'File'],fn($r)=>'/admin/documents/'.$r['id']).pagination((int)scalar('SELECT COUNT(*)'.$where,$params),15).
        '<details class="panel spaced"><summary>Add document</summary>'.form('/admin/documents',$fields,'Upload document',true).'</details>');
}

