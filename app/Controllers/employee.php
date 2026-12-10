<?php
function employeePortal(string $section,?int $id,bool $download,string $method): void {
    $user=role('employee','hr','finance','it','manager');
    $employee=row('SELECT e.*,d.name AS department,m.name AS manager FROM employees e JOIN departments d ON d.id=e.department_id LEFT JOIN employees em ON em.id=e.manager_id LEFT JOIN users m ON m.id=em.user_id WHERE e.user_id=?',[$user['id']])??abort(403);
    if ($download && ($id===null || !in_array($section,['documents','attachments'],true) || $method!=='GET')) { abort(404); }
    if ($section==='tickets') { tickets($user,$id,$method,'Internal'); return; }
    if ($section==='attachments' && $download) { ticketFile($user,$id,'Internal',userHas($user,'helpdesk')); }
    if ($section==='support' && userHas($user,'helpdesk')) { tickets($user,$id,$method,'Internal',true); return; }
    if ($section==='notifications' && $id===null) { notifications($user,$method); return; }
    if ($section==='leave' && $id===null) { employeeLeave($user,$employee,$method); return; }
    if ($section==='tasks') { employeeTasks($user,$employee,$id,$method); return; }
    if ($section==='approvals' && userHas($user,'approvals')) { approvals($user,$employee,$id,$method); return; }
    if ($section==='people' && userHas($user,'people')) { recordModule($user,'/employee/people',managementModules()['employees'],$id,$method,false); return; }
    if ($section==='billing' && userHas($user,'billing')) { recordModule($user,'/employee/billing',managementModules()['invoices'],$id,$method,false); return; }
    if ($section==='assets' && userHas($user,'helpdesk')) { recordModule($user,'/employee/assets',managementModules()['assets'],$id,$method,true); return; }
    if ($section==='maintenance' && userHas($user,'helpdesk')) { recordModule($user,'/employee/maintenance',managementModules()['maintenance'],$id,$method,true); return; }
    if ($section==='expenses' && userHas($user,'billing')) { recordModule($user,'/employee/expenses',managementModules()['expenses'],$id,$method,true); return; }
    if ($method!=='GET') { abort(404); }
    if ($section==='documents') {
        if ($download) {
            download(row('SELECT d.* FROM documents d JOIN document_permissions p ON p.document_id=d.id WHERE d.id=? AND p.role_id=?',[$id,$user['role_id']])??abort(404));
        }
        if ($id!==null) { abort(404); }
        $offset=(pageNumber()-1)*15;
        $query=' FROM documents d JOIN document_permissions p ON p.document_id=d.id JOIN document_categories c ON c.id=d.category_id WHERE p.role_id=? AND d.title LIKE ?';
        $params=[$user['role_id'],'%'.searchTerm().'%'];
        portal($user,'Document centre',searchForm('Document title').table(rows('SELECT d.id,d.title,d.description,c.name AS category'.$query.' ORDER BY d.title LIMIT 15 OFFSET '.$offset,$params),['title'=>'Document','category'=>'Category','description'=>'Description'],fn($r)=>'/employee/documents/'.$r['id'].'/download').pagination((int)scalar('SELECT COUNT(*)'.$query,$params),15));
        return;
    }
    if ($id!==null) { abort(404); }
    if ($section==='directory') {
        employeesDirectory($user); return;
    }
    if ($section==='leaves' && userHas($user,'people')) {
        $offset=(pageNumber()-1)*15;
        $where=' FROM leave_requests l JOIN employees e ON e.id=l.employee_id JOIN users u ON u.id=e.user_id WHERE u.name LIKE ?';
        $params=['%'.searchTerm().'%'];
        portal($user,'Department leave records',searchForm('Employee name').table(rows('SELECT u.name,l.type,l.starts_on,l.ends_on,l.status'.$where.' ORDER BY l.id DESC LIMIT 15 OFFSET '.$offset,$params),['name'=>'Employee','type'=>'Type','starts_on'=>'From','ends_on'=>'To','status'=>'Status']).pagination((int)scalar('SELECT COUNT(*)'.$where,$params),15));
        return;
    }
    if ($section==='summary' && userHas($user,'approvals')) {
        $department=$employee['department_id'];
        $people=scalar('SELECT COUNT(*) FROM employees WHERE department_id=?',[$department]);
        $leave=scalar("SELECT COUNT(*) FROM leave_requests l JOIN employees e ON e.id=l.employee_id WHERE e.department_id=? AND l.status='Pending'",[$department]);
        $tasks=scalar("SELECT COUNT(*) FROM employee_tasks t JOIN employees e ON e.id=t.employee_id WHERE e.department_id=? AND t.status='Pending'",[$department]);
        portal($user,$employee['department'].' summary',stats(['Staff'=>$people,'Pending leave approvals'=>$leave,'Pending tasks'=>$tasks]));
        return;
    }
    if ($section!=='') { abort(404); }
    $data=['Employee ID'=>$employee['staff_no'],'Department'=>$employee['department'],'Employment status'=>$employee['status'],'Leave balance'=>$employee['leave_balance'].' days',
      'Pending tasks'=>scalar("SELECT COUNT(*) FROM employee_tasks WHERE employee_id=? AND status='Pending'",[$employee['id']]),
      'Unread notices'=>scalar('SELECT COUNT(*) FROM notifications WHERE user_id=? AND seen=0',[$user['id']])];
    portal($user,'Employee overview','<p>Welcome, '.e($user['name']).' · '.e($employee['position']).' · Reporting manager: '.e($employee['manager']??'Department leadership').'</p>'.stats($data).'<div class="panel spaced"><h2>Internal announcements</h2>'.announcementList('Employee').'</div>');
}
function employeesDirectory(array $user): void {
    $department=max(0,(int)($_GET['department']??0));
    $pattern='%'.searchTerm().'%';
    $where=' FROM employees e JOIN users u ON u.id=e.user_id JOIN departments d ON d.id=e.department_id WHERE (u.name LIKE ? OR e.staff_no LIKE ?) AND (?=0 OR e.department_id=?)';
    $params=[$pattern,$pattern,$department,$department];
    $offset=(pageNumber()-1)*15;
    $records=rows('SELECT e.staff_no,u.name,d.name AS department,e.position,u.email,e.extension,e.status'.$where.' ORDER BY u.name,e.id LIMIT 15 OFFSET '.$offset,$params);
    portal($user,'Employee directory',searchForm('Employee name or ID',selectField('Department','department',[0=>'All departments']+options('departments','name'),$department)).
      table($records,['staff_no'=>'Employee ID','name'=>'Name','department'=>'Department','position'=>'Position','email'=>'Work email','extension'=>'Extension','status'=>'Status']).pagination((int)scalar('SELECT COUNT(*)'.$where,$params),15));
}
function dateInput(string $field): string {
    $input=required($field,10);
    $date=DateTimeImmutable::createFromFormat('!Y-m-d',$input);
    if (!$date || $date->format('Y-m-d')!==$input || $date->format('Y')<'1000') { throw new DomainException('Enter a valid calendar date.'); }
    return $input;
}
function employeeLeave(array $user,array $employee,string $method): void {
    $types=['Annual'=>'Annual','Personal'=>'Personal','Other'=>'Other'];
    if ($method==='POST') {
        $start=dateInput('starts_on'); $end=dateInput('ends_on'); $type=required('type',30); $reason=required('reason',3000);
        if ($end<$start || $start<date('Y-m-d') || !isset($types[$type])) { throw new DomainException('Use a valid leave type and a current or future date range.'); }
        $id=transaction(function () use ($employee,$start,$end,$type,$reason) {
            $locked=row('SELECT manager_id FROM employees WHERE id=? FOR UPDATE',[$employee['id']]);
            if (scalar("SELECT id FROM leave_requests WHERE employee_id=? AND status IN ('Pending','Approved') AND starts_on<=? AND ends_on>=? LIMIT 1",[$employee['id'],$end,$start])) {
                throw new DomainException('These dates overlap an existing leave request.');
            }
            $id=insert('leave_requests',['employee_id'=>$employee['id'],'type'=>$type,'starts_on'=>$start,'ends_on'=>$end,'reason'=>$reason]);
            $manager=$locked['manager_id'] ? scalar('SELECT user_id FROM employees WHERE id=?',[$locked['manager_id']]) : null;
            if ($manager) { notify((int)$manager,'Leave request #'.$id.' is ready for review.'); }
            return $id;
        });
        audit('leave_requested','leave:'.$id,'create');
        redirect('/employee/leave','Leave request submitted.');
    }
    $offset=(pageNumber()-1)*15;
    $items=rows('SELECT type,starts_on,ends_on,reason,status FROM leave_requests WHERE employee_id=? ORDER BY id DESC LIMIT 15 OFFSET '.$offset,[$employee['id']]);
    portal($user,'Leave requests',table($items,['type'=>'Type','starts_on'=>'From','ends_on'=>'To','reason'=>'Reason','status'=>'Status']).pagination((int)scalar('SELECT COUNT(*) FROM leave_requests WHERE employee_id=?',[$employee['id']]),15).
       '<div class="panel"><h2>Request leave</h2>'.form('/employee/leave',selectField('Leave type','type',$types).field('Start date','starts_on','date').field('End date','ends_on','date').field('Reason','reason','textarea'),'Submit leave request').'</div>');
}
function approvals(array $user,array $employee,?int $id,string $method): void {
    $base=' FROM leave_requests l JOIN employees e ON e.id=l.employee_id JOIN users u ON u.id=e.user_id WHERE e.manager_id=?';
    if ($id===null) {
        if ($method!=='GET') { abort(404); }
        $filter=' AND u.name LIKE ?';
        $params=[$employee['id'],'%'.searchTerm().'%'];
        $offset=(pageNumber()-1)*15;
        portal($user,'Leave approvals',searchForm('Employee name').table(rows('SELECT l.id,u.name,l.type,l.starts_on,l.ends_on,l.status'.$base.$filter." ORDER BY (l.status='Pending') DESC,l.id DESC LIMIT 15 OFFSET ".$offset,$params),['name'=>'Employee','type'=>'Type','starts_on'=>'From','ends_on'=>'To','status'=>'Status'],fn($r)=>'/employee/approvals/'.$r['id']).pagination((int)scalar('SELECT COUNT(*)'.$base.$filter,$params),15));
        return;
    }
    $record=row('SELECT l.*,e.user_id,u.name'.$base.' AND l.id=?',[$employee['id'],$id])??abort(404);
    if ($method==='POST') {
        $status=required('status',30);
        if (!in_array($status,['Approved','Rejected'],true)) { throw new DomainException('Choose a valid decision.'); }
        transaction(function () use ($record,$status,$user,$employee,$id) {
            $locked=row('SELECT id,leave_balance FROM employees WHERE id=? AND manager_id=? FOR UPDATE',[$record['employee_id'],$employee['id']]);
            $leave=row("SELECT * FROM leave_requests WHERE id=? AND employee_id=? AND status='Pending' FOR UPDATE",[$id,$record['employee_id']]);
            if (!$locked || !$leave) { throw new DomainException('This leave request can no longer be reviewed.'); }
            if ($status==='Approved' && $leave['type']==='Annual') {
                $days=(new DateTimeImmutable($leave['starts_on']))->diff(new DateTimeImmutable($leave['ends_on']))->days+1;
                if ($locked['leave_balance']<$days) { throw new DomainException('The employee has insufficient annual leave.'); }
                query('UPDATE employees SET leave_balance=leave_balance-? WHERE id=?',[$days,$locked['id']]);
            }
            query('UPDATE leave_requests SET status=?,reviewed_by=? WHERE id=?',[$status,$user['id'],$id]);
            notify((int)$record['user_id'],'Leave request #'.$id.' was '.strtolower($status).'.');
        });
        audit('leave_reviewed','leave:'.$id,'update');
        redirect('/employee/approvals/'.$id,'Decision saved.');
    }
    $content='<p>'.e($record['name']).' · '.e($record['type']).' · '.e($record['starts_on']).' to '.e($record['ends_on']).' · '.e($record['status']).'</p><p class="text-block">'.e($record['reason']).'</p>';
    if ($record['status']==='Pending') {
        $content.=form('/employee/approvals/'.$id,selectField('Decision','status',['Approved'=>'Approve','Rejected'=>'Reject']),'Save decision',false,'Record this leave decision?');
    }
    portal($user,'Review leave request','<div class="panel">'.$content.'</div>');
}
function employeeTasks(array $user,array $employee,?int $id,string $method): void {
    $params=[$employee['id']];
    if ($id===null) {
        if ($method!=='GET') { abort(404); }
        $offset=(pageNumber()-1)*15;
        $params[]='%'.searchTerm().'%';
        $base=' FROM employee_tasks WHERE employee_id=? AND title LIKE ?';
        portal($user,'Assigned tasks',searchForm('Task title').table(rows('SELECT id,title,due_date,priority,status'.$base.' ORDER BY due_date,id LIMIT 15 OFFSET '.$offset,$params),['title'=>'Task','due_date'=>'Due','priority'=>'Priority','status'=>'Status'],fn($r)=>'/employee/tasks/'.$r['id']).pagination((int)scalar('SELECT COUNT(*)'.$base,$params),15));
        return;
    }
    $task=row('SELECT * FROM employee_tasks WHERE employee_id=? AND id=?',[$employee['id'],$id])??abort(404);
    if ($method==='POST') {
        query("UPDATE employee_tasks SET status='Completed' WHERE employee_id=? AND id=?",[$employee['id'],$id]);
        audit('task_completed','task:'.$id,'update');
        redirect('/employee/tasks/'.$id,'Task completed.');
    }
    portal($user,$task['title'],'<div class="panel"><p class="text-block">'.e($task['description']).'</p><p>Due '.e($task['due_date']).' · '.e($task['priority']).' · '.e($task['status']).'</p>'.
      ($task['status']!=='Completed'?form('/employee/tasks/'.$id,'','Mark complete'):'').'</div>');
}

