<?php
require ROOT . '/app/Controllers/employee.php';

function portalNav(array $user): array {
    $common = ['Account settings'=>'/profile'];
    if ($user['role']==='customer') {
        return ['Overview'=>'/customer','Catalogue'=>'/products','Basket'=>'/customer/basket','Orders'=>'/customer/orders','Invoices'=>'/customer/invoices','Support tickets'=>'/customer/tickets','Notifications'=>'/customer/notifications']+$common;
    }
    if ($user['role']==='admin') {
        $nav = ['Overview'=>'/admin','Notifications'=>'/admin/notifications'];
        foreach (managementModules() as $key=>$module) { $nav[$module[0]]='/admin/'.$key; }
        return $nav + $common;
    }
    $nav = ['Overview'=>'/employee','Directory'=>'/employee/directory','Leave requests'=>'/employee/leave','Assigned tasks'=>'/employee/tasks','Document centre'=>'/employee/documents','IT helpdesk'=>'/employee/tickets','Notifications'=>'/employee/notifications'];
    $departmentLinks = [
        'people'=>['People management'=>'/employee/people','Leave records'=>'/employee/leaves'],
        'billing'=>['Billing records'=>'/employee/billing','Expense records'=>'/employee/expenses'],
        'helpdesk'=>['Support queue'=>'/employee/support','IT inventory'=>'/employee/assets','Maintenance records'=>'/employee/maintenance'],
        'approvals'=>['Approvals'=>'/employee/approvals','Department summary'=>'/employee/summary']
    ];
    foreach ($departmentLinks as $permission=>$links) {
        if (userHas($user,$permission)) { $nav += $links; }
    }
    return $nav + $common;
}
function portal(array $user,string $title,string $body): void { layout($title,$body,portalNav($user)); }

function notifications(array $user,string $method): void {
    $url = area($user).'/notifications';
    if ($method==='POST') {
        query('UPDATE notifications SET seen=1 WHERE user_id=?',[$user['id']]);
        redirect($url,'Notifications marked as read.');
    }
    $offset = (pageNumber()-1)*15;
    $items = rows('SELECT body,IF(seen,\'Read\',\'Unread\') AS status,created_at FROM notifications WHERE user_id=? ORDER BY id DESC LIMIT 15 OFFSET '.$offset,[$user['id']]);
    portal($user,'Notifications',form($url,'','Mark all as read').table($items,['body'=>'Notification','status'=>'Status','created_at'=>'Time']).pagination((int)scalar('SELECT COUNT(*) FROM notifications WHERE user_id=?',[$user['id']]),15));
}
function announcementList(string $audience): string {
    return table(rows("SELECT title,body,created_at FROM announcements WHERE audience IN ('All',?) ORDER BY id DESC LIMIT 5",[$audience]),['title'=>'Announcement','body'=>'Update','created_at'=>'Published']);
}
function customerPortal(string $section,?int $id,bool $download,string $method): void {
    $user = role('customer');
    $client = row('SELECT * FROM customers WHERE user_id=?',[$user['id']]) ?? abort(403);
    if ($download && ($id===null || !in_array($section,['invoices','attachments'],true) || $method!=='GET')) { abort(404); }
    if ($section==='basket' && $id===null) { basket($user,$client,$method); return; }
    if ($section==='tickets') { tickets($user,$id,$method,'Customer'); return; }
    if ($section==='attachments' && $download) { ticketFile($user,$id,'Customer',false); }
    if ($section==='notifications' && $id===null) { notifications($user,$method); return; }
    if ($method!=='GET') { abort(404); }
    if ($section==='orders') { customerOrders($user,$client,$id); return; }
    if ($section==='invoices') { customerInvoices($user,$client,$id,$download); return; }
    if ($section!=='' || $id!==null) { abort(404); }
    $id = $client['id'];
    $data = [
       'Account status'=>$user['status'], 'Total orders'=>scalar('SELECT COUNT(*) FROM orders WHERE customer_id=?',[$id]),
       'Pending orders'=>scalar("SELECT COUNT(*) FROM orders WHERE customer_id=? AND status='Pending'",[$id]),
       'Outstanding invoices'=>money(scalar("SELECT COALESCE(SUM(i.total),0) FROM invoices i JOIN orders o ON o.id=i.order_id WHERE o.customer_id=? AND i.payment_status='Outstanding'",[$id])),
       'Open support tickets'=>scalar("SELECT COUNT(*) FROM support_tickets WHERE requester_id=? AND status NOT IN ('Resolved','Closed')",[$user['id']]),
       'Unread notices'=>scalar('SELECT COUNT(*) FROM notifications WHERE user_id=? AND seen=0',[$user['id']])
    ];
    portal($user,'Customer overview','<p class="portal-header-text">Welcome, '.e($user['name']).'. '.e(scalar("SELECT setting_value FROM application_settings WHERE setting_key='portal_notice'")).'</p>'.stats($data) .
       '<div class="panel spaced"><h2>Recent orders</h2>'.table(rows('SELECT id,reference,status,created_at FROM orders WHERE customer_id=? ORDER BY id DESC LIMIT 5',[$id]),['reference'=>'Order','status'=>'Status','created_at'=>'Date'],fn($r)=>'/customer/orders/'.$r['id']).'</div>' .
       '<div class="panel spaced"><h2>Company announcements</h2>'.announcementList('Customer').'</div>');
}
function basket(array $user,array $client,string $method): void {
    $basket = $_SESSION['basket'] ?? [];
    if ($method==='POST') {
        if (input('intent')==='checkout') {
            $address = required('address',3000);
            if (!$basket) { throw new DomainException('Add a product before checking out.'); }
            ksort($basket);
            $order = transaction(function () use ($basket,$address,$client,$user) {
                $prices=[]; $total=0;
                foreach ($basket as $id=>$quantity) {
                    $product = row('SELECT id,name,price,stock FROM products WHERE id=? FOR UPDATE',[$id]);
                    if (!$product || $quantity > $product['stock']) { throw new DomainException('Stock changed. Review the quantities in your basket.'); }
                    $prices[] = ['product_id'=>$id,'description'=>$product['name'],'quantity'=>$quantity,'unit_price'=>$product['price']];
                    $total += (int) str_replace('.','',$product['price'])*$quantity;
                    query('UPDATE products SET stock=stock-? WHERE id=?',[$quantity,$id]);
                }
                $total = sprintf('%d.%02d',intdiv($total,100),$total%100);
                $reference = strtoupper(bin2hex(random_bytes(6)));
                $order = insert('orders',['customer_id'=>$client['id'],'reference'=>'NX-'.$reference,'total'=>$total,'delivery_address'=>$address]);
                $invoice = insert('invoices',['order_id'=>$order,'number'=>'INV-'.$reference,'billing_name'=>$user['name'],'billing_address'=>$address,'total'=>$total,'due_date'=>date('Y-m-d',strtotime('+30 days'))]);
                foreach ($prices as $item) {
                    insert('order_items',['order_id'=>$order]+$item);
                    unset($item['product_id']);
                    insert('invoice_items',['invoice_id'=>$invoice]+$item);
                }
                notify((int)$user['id'],'Order NX-'.$reference.' received. Your sample invoice is available.');
                return $order;
            });
            unset($_SESSION['basket']);
            audit('order_created','order:'.$order,'create');
            redirect('/customer/orders/'.$order,'Order submitted.');
        }
        $productId = (int) required('product_id',10);
        if (input('intent')==='remove') {
            unset($basket[$productId]);
            $_SESSION['basket']=$basket;
            redirect('/customer/basket','Item removed.');
        }
        $quantity = filter_var(required('quantity',5),FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>999]]);
        $count = ($basket[$productId] ?? 0) + (int)$quantity;
        $stock = scalar('SELECT stock FROM products WHERE id=?',[$productId]);
        if (!$quantity || $count > (int)$stock) { throw new DomainException('Enter a quantity within the available stock.'); }
        $basket[$productId]=$count;
        $_SESSION['basket']=$basket;
        redirect('/customer/basket','Product added to your basket.');
    }
    $body = '<p><a href="/products">Continue browsing the catalogue</a></p>';
    foreach ($basket as $id=>$quantity) {
        $item = row('SELECT name,price,stock FROM products WHERE id=?',[$id]);
        $body .= '<div class="panel spaced"><h2>'.e($item['name']??'Unavailable product').'</h2><p>Quantity: '.e($quantity).' · '.money(($item['price']??0)*$quantity).'</p>' .
           form('/customer/basket','<input type="hidden" name="product_id" value="'.e($id).'"><input type="hidden" name="intent" value="remove">','Remove item') . '</div>';
    }
    $body .= $basket ? '<div class="panel spaced"><h2>Delivery details</h2>'.form('/customer/basket','<input type="hidden" name="intent" value="checkout">'.field('Delivery address','address','textarea',$client['address']),'Place order',false,'Submit this order?').'</div>' : '<div class="panel">Your basket is empty.</div>';
    portal($user,'Basket',$body);
}
function customerOrders(array $user,array $client,?int $id): void {
    if ($id===null) {
        $pattern='%'.searchTerm().'%';
        $offset=(pageNumber()-1)*15;
        $where=' FROM orders WHERE customer_id=? AND reference LIKE ?';
        $params=[$client['id'],$pattern];
        $items=rows('SELECT id,reference,status,CONCAT(\'RM \',total) AS amount,created_at'.$where.' ORDER BY id DESC LIMIT 15 OFFSET '.$offset,$params);
        portal($user,'Orders',searchForm('Order reference').table($items,['reference'=>'Reference','status'=>'Status','amount'=>'Total','created_at'=>'Date'],fn($r)=>'/customer/orders/'.$r['id']).pagination((int)scalar('SELECT COUNT(*)'.$where,$params),15));
        return;
    }
    $order = row('SELECT * FROM orders WHERE id=? AND customer_id=?',[$id,$client['id']]) ?? abort(404);
    $invoiceId = scalar('SELECT id FROM invoices WHERE order_id=?',[$id]);
    portal($user,'Order '.$order['reference'],'<div class="panel"><p>'.e($order['status']).' · '.money($order['total']).'</p><h2>Delivery address</h2><p class="text-block">'.e($order['delivery_address']).'</p>' .
        table(rows('SELECT description,quantity,unit_price FROM order_items WHERE order_id=? ORDER BY id',[$id]),['description'=>'Product','quantity'=>'Quantity','unit_price'=>'Unit price (RM)']) .
        ($invoiceId ? '<a href="/customer/invoices/'.e($invoiceId).'">View invoice</a>' : '') . '</div>');
}
function customerInvoices(array $user,array $client,?int $id,bool $download): void {
    $base=' FROM invoices i JOIN orders o ON o.id=i.order_id WHERE o.customer_id=?';
    if ($id===null) {
        $offset=(pageNumber()-1)*15; $where=$base.' AND i.number LIKE ?';
        $params=[$client['id'],'%'.searchTerm().'%'];
        portal($user,'Invoices',searchForm('Invoice number').table(rows('SELECT i.id,i.number,i.total,i.payment_status,i.due_date'.$where.' ORDER BY i.id DESC LIMIT 15 OFFSET '.$offset,$params),['number'=>'Invoice','total'=>'Total (RM)','payment_status'=>'Payment','due_date'=>'Due'],fn($r)=>'/customer/invoices/'.$r['id']).pagination((int)scalar('SELECT COUNT(*)'.$where,$params),15));
        return;
    }
    $invoice=row('SELECT i.*'.$base.' AND i.id=?',[$client['id'],$id]) ?? abort(404);
    $items=rows('SELECT description,quantity,unit_price FROM invoice_items WHERE invoice_id=? ORDER BY id',[$id]);
    audit('invoice_access','invoice:'.$id,$download?'download':'view');
    if ($download) {
        header('Content-Type: text/plain; charset=UTF-8');
        header('Content-Disposition: attachment; filename="nexora-invoice-'.$id.'.txt"');
        echo "Nexora Technologies Sdn. Bhd.\nFictional invoice ".$invoice['number']."\n".$invoice['billing_name']."\n".$invoice['billing_address']."\n\n";
        foreach ($items as $item) { echo $item['quantity'].' × '.$item['description'].' @ '.money($item['unit_price'])."\n"; }
        echo "\nTotal: ".money($invoice['total'])."\nDue: ".$invoice['due_date']."\nStatus: ".$invoice['payment_status']."\n";
        exit;
    }
    portal($user,'Invoice '.$invoice['number'],'<div class="panel"><h2>Bill to</h2><p>'.e($invoice['billing_name']).'</p><p class="text-block">'.e($invoice['billing_address']).'</p><p>Due '.e($invoice['due_date']).' · '.e($invoice['payment_status']).'</p>' .
       table($items,['description'=>'Item','quantity'=>'Quantity','unit_price'=>'Unit price (RM)']).'<strong>'.money($invoice['total']).'</strong><div class="actions"><button data-print class="btn btn-outline-primary">Print</button><a class="btn btn-primary" href="/customer/invoices/'.$id.'/download">Download sample invoice</a></div></div>');
}
function ticketFile(array $user,int $id,string $channel,bool $staff): never {
    $sql='SELECT a.* FROM ticket_attachments a JOIN support_tickets t ON t.id=a.ticket_id WHERE a.id=?';
    $params=[$id];
    if (!$staff) { $sql.=' AND t.requester_id=? AND t.channel=?'; $params[]=$user['id']; $params[]=$channel; }
    download(row($sql,$params)??abort(404));
}
function userHas(array $user,string $permission): bool {
    static $grants = [];
    $grants[$user['role_id']] ??= query('SELECT p.code FROM role_permissions rp JOIN permissions p ON p.id=rp.permission_id WHERE rp.role_id=?',[$user['role_id']])->fetchAll(PDO::FETCH_COLUMN);
    return in_array($permission,$grants[$user['role_id']],true);
}
function tickets(array $user,?int $id,string $method,string $channel,bool $staff=false): void {
    $root=area($user).($staff && $user['role']!=='admin'?'/support':'/tickets');
    $priorityOptions=array_combine(['Low','Medium','High','Critical'],['Low','Medium','High','Critical']);
    $statusOptions=array_combine(['Open','In Progress','Pending Customer','Resolved','Closed'],['Open','In Progress','Pending Customer','Resolved','Closed']);
    $filter=$staff?' WHERE 1=1':' WHERE t.requester_id=? AND t.channel=?';
    $params=$staff?[]:[$user['id'],$channel];
    if ($id===null) {
        if ($method==='POST') {
            if ($staff) { abort(404); }
            $category=(int)required('category_id',10);
            $priority=required('priority',30);
            if (!isset(options('support_ticket_categories','name')[$category]) || !isset($priorityOptions[$priority])) {
                throw new DomainException('Choose a valid category and priority.');
            }
            $data=['requester_id'=>$user['id'],'category_id'=>$category,'channel'=>$channel,'priority'=>$priority,'subject'=>required('subject'),'description'=>required('description',10000)];
            $file=upload('attachment');
            try {
                $id=transaction(function () use ($data,$file) {
                    $id=insert('support_tickets',$data);
                    if ($file) { insert('ticket_attachments',['ticket_id'=>$id]+$file); }
                    return $id;
                });
            } catch (Throwable $error) { discardUpload($file); throw $error; }
            audit('ticket_created','ticket:'.$id,'create');
            if ($file) { audit('document_upload','ticket:'.$id,'upload'); }
            redirect($root.'/'.$id,'Support ticket opened.');
        }
        $filter.=' AND t.subject LIKE ?'; $params[]='%'.searchTerm().'%';
        $status=is_string($_GET['status']??null)?$_GET['status']:'';
        if (isset($statusOptions[$status])) { $filter.=' AND t.status=?'; $params[]=$status; }
        $offset=(pageNumber()-1)*15;
        $body=searchForm('Ticket subject',selectField('Status','status',[''=>'All statuses']+$statusOptions,$status)).
            table(rows('SELECT t.id,t.subject,t.priority,t.status,t.channel,t.created_at FROM support_tickets t'.$filter.' ORDER BY t.id DESC LIMIT 15 OFFSET '.$offset,$params),['subject'=>'Subject','priority'=>'Priority','status'=>'Status','channel'=>'Queue','created_at'=>'Opened'],fn($r)=>$root.'/'.$r['id']).
            pagination((int)scalar('SELECT COUNT(*) FROM support_tickets t'.$filter,$params),15);
        if (!$staff) {
            $body.='<div class="panel spaced"><h2>Open a ticket</h2>'.form($root,selectField('Category','category_id',options('support_ticket_categories','name')).
            selectField('Priority','priority',$priorityOptions,'Medium').field('Subject','subject').field('Description','description','textarea').field('Sample attachment','attachment','file','',false),'Submit ticket',true).'</div>';
        }
        portal($user,$staff?'Support queue':'Support tickets',$body);
        return;
    }
    $ticket=row('SELECT t.*,c.name AS category,u.name AS requester FROM support_tickets t JOIN support_ticket_categories c ON c.id=t.category_id JOIN users u ON u.id=t.requester_id'.$filter.' AND t.id=?',array_merge($params,[$id]))??abort(404);
    if ($method==='POST') {
        if ($staff && input('intent')==='status') {
            $status=required('status');
            if (!isset($statusOptions[$status])) { throw new DomainException('Choose a valid status.'); }
            transaction(function () use ($status,$user,$id,$ticket) {
                query('UPDATE support_tickets SET status=?,assigned_to=? WHERE id=?',[$status,$user['id'],$id]);
                notify((int)$ticket['requester_id'],'Support ticket #'.$id.' is now '.$status.'.');
            });
            audit('ticket_updated','ticket:'.$id,'update');
            redirect($root.'/'.$id,'Ticket status updated.');
        }
        $body=required('body',10000);
        $file=upload('attachment');
        try {
            transaction(function () use ($user,$id,$body,$file,$ticket,$staff) {
                $locked=row('SELECT status FROM support_tickets WHERE id=? FOR UPDATE',[$id]);
                if (!$locked || $locked['status']==='Closed') { throw new DomainException('This ticket is closed.'); }
                insert('ticket_replies',['ticket_id'=>$id,'user_id'=>$user['id'],'body'=>$body]);
                if ($file) { insert('ticket_attachments',['ticket_id'=>$id]+$file); }
                $recipient=$staff?$ticket['requester_id']:$ticket['assigned_to'];
                if ($recipient && $recipient!==$user['id']) { notify((int)$recipient,'New reply on support ticket #'.$id.'.'); }
            });
        } catch (Throwable $error) { discardUpload($file); throw $error; }
        audit('ticket_replied','ticket:'.$id,'reply');
        if ($file) { audit('document_upload','ticket:'.$id,'upload'); }
        redirect($root.'/'.$id,'Reply added.');
    }
    $replies=rows('SELECT u.name,r.body,r.created_at FROM ticket_replies r JOIN users u ON u.id=r.user_id WHERE r.ticket_id=? ORDER BY r.id',[$id]);
    $files=rows('SELECT id,original_name FROM ticket_attachments WHERE ticket_id=? ORDER BY id',[$id]);
    $body='<div class="panel"><p>'.e($ticket['category']).' · '.e($ticket['priority']).' · '.e($ticket['status']).'</p><p class="text-block">'.e($ticket['description']).'</p><h2>Conversation</h2>'.
        table($replies,['name'=>'From','body'=>'Reply','created_at'=>'Time']).'<h2>Attachments</h2>'.table($files,['original_name'=>'File'],fn($r)=>area($user).'/attachments/'.$r['id'].'/download');
    if ($ticket['status']!=='Closed') {
        $body.=form($root.'/'.$id,field('Reply','body','textarea').field('Sample attachment','attachment','file','',false),'Send reply',true);
    }
    if ($staff) {
        $body.='<h2 class="spaced">Update ticket</h2>'.form($root.'/'.$id,'<input type="hidden" name="intent" value="status">'.selectField('Status','status',$statusOptions,$ticket['status']),'Update status');
    }
    portal($user,$ticket['subject'],$body.'</div>');
}

