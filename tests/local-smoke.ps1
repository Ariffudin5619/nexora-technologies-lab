param(
    [Parameter(Mandatory=$true)][string]$CredentialsFile,
    [string]$BaseUrl = 'http://127.0.0.1:8080'
)
$ErrorActionPreference = 'Stop'
if (([uri]$BaseUrl).Host -notin @('127.0.0.1','localhost','::1')) {
    throw 'Integration tests require a loopback URL.'
}
Add-Type -AssemblyName System.Net.Http
$accounts = @{}
Get-Content -LiteralPath $CredentialsFile | ForEach-Object {
    if ($_ -match '^(\S+@nexora\.example)\s+(\S+)$') { $accounts[$Matches[1]] = $Matches[2] }
}
function New-Client {
    $handler = [System.Net.Http.HttpClientHandler]::new()
    $handler.UseProxy = $false
    $handler.CookieContainer = [System.Net.CookieContainer]::new()
    return [System.Net.Http.HttpClient]::new($handler)
}
function Read-Response($response, [int]$status, [string]$expected, [string]$path) {
    $text = $response.Content.ReadAsStringAsync().GetAwaiter().GetResult()
    if ([int]$response.StatusCode -ne $status -or ($expected -and !$text.Contains($expected))) {
        throw "$path returned $([int]$response.StatusCode), expected $status and text '$expected'."
    }
    return [pscustomobject]@{ Text=$text; Path=$response.RequestMessage.RequestUri.AbsolutePath }
}
function Read-Page($client, [string]$path, [string]$expected = '', [int]$status = 200) {
    $response = $client.GetAsync("$BaseUrl$path").GetAwaiter().GetResult()
    Read-Response $response $status $expected $path
}
function Submit($client, $page, [string]$path, [hashtable]$fields, [string]$expected, [string]$fileField = '', [int]$status = 200) {
    $csrf = [regex]::Match($page.Text, 'name="_csrf" value="([a-f0-9]+)"').Groups[1].Value
    if (!$csrf) { throw "No form token for $path." }
    $fields['_csrf'] = $csrf
    if ($fileField) {
        $content = [System.Net.Http.MultipartFormDataContent]::new()
        foreach ($key in $fields.Keys) {
            $content.Add([System.Net.Http.StringContent]::new([string]$fields[$key]),$key)
        }
        $part = [System.Net.Http.StringContent]::new('Fictional sample document for Nexora integration verification.')
        $content.Add($part,$fileField,'nexora-sample.txt')
    } else {
        $encoded = ($fields.Keys | ForEach-Object { [uri]::EscapeDataString($_) + '=' + [uri]::EscapeDataString([string]$fields[$_]) }) -join '&'
        $content = [System.Net.Http.StringContent]::new($encoded,[Text.Encoding]::UTF8,'application/x-www-form-urlencoded')
    }
    try {
        $response = $client.PostAsync("$BaseUrl$path",$content).GetAwaiter().GetResult()
        Read-Response $response $status $expected $path
    } finally { $content.Dispose() }
}
function Sign-In([string]$role, [string]$path, [string]$expected) {
    $email = "$role@nexora.example"
    if (!$accounts.ContainsKey($email)) { throw "Missing test credential for $role." }
    $client = New-Client
    $page = Read-Page $client $path 'Sign in'
    $null = Submit $client $page $path @{email=$email;password=$accounts[$email]} $expected
    return $client
}
$public = New-Client
$paths = @{
    '/'='Transforming businesses';'/about'='Leadership';'/services'='Enterprise IT services';
    '/products?q=Aster'='Aster Workstation';'/products/1'='Aster Workstation';'/news'='Latest';'/careers'='Kuala Lumpur';
    '/faq'='Frequently asked';'/privacy'='Privacy policy';'/terms'='Terms and conditions'
}
$paths['/news']='Insights'
$paths['/careers']='Service Coordinator'
foreach ($path in $paths.Keys) { $null=Read-Page $public $path $paths[$path] }
foreach ($service in @('managed-it','networking','cloud','cybersecurity','data-protection','technical-support','consulting','infrastructure')) {
    $null=Read-Page $public "/services/$service" 'What the service includes'
}
$null=Read-Page $public '/missing-page' 'Page unavailable' 404
$null=Read-Page $public '/database/schema.sql' 'Page unavailable' 404
$null=Read-Page $public '/assets/vendor/bootstrap.min.css' 'Bootstrap'
$null=Read-Page $public '/assets/vendor/chart.umd.js' 'Chart.js'
$contact=Read-Page $public '/contact' 'Full name'
$null=Submit $public $contact '/contact' @{name='Aina Fictional';company='Fictional Company';email='smoke@nexora.example';phone='03-0000-0000';subject='Fixture enquiry';message='Please provide branch service information.'} 'Enquiry received'
$job=Read-Page $public '/careers/1' 'Apply for this role'
$null=Submit $public $job '/careers/1' @{name='Aina Fictional';email='smoke@nexora.example';cover_note='Sample application for a fictional role.'} 'Application received.' 'resume'
'PASS public pages, local assets, contact, application upload and public file separation'

$accounts['smoke@nexora.example']=[guid]::NewGuid().ToString('N')
$newAddress=('smoke.'+[guid]::NewGuid().ToString('N')+'@nexora.example')
$register=Read-Page $public '/register' 'Create account'
$null=Submit $public $register '/register' @{name='Smoke Test Customer';company='Nexora Fixture Client';email=$newAddress;password=$accounts['smoke@nexora.example'];address='12 Jalan Rekaan, Kuala Lumpur'} 'Customer account created.'
$login=Read-Page $public '/login' 'Sign in'
$null=Submit $public $login '/login' @{email=$newAddress;password=$accounts['smoke@nexora.example']} 'Customer overview'
$null=Read-Page $public '/admin' 'Access denied' 403
$null=Read-Page $public '/customer/orders/1' 'Page unavailable' 404
$product=Read-Page $public '/products/1' 'Add to basket'
$basket=Submit $public $product '/customer/basket' @{product_id=1;quantity=1} 'Product added'
$order=Submit $public $basket '/customer/basket' @{intent='checkout';address='12 Jalan Rekaan, Kuala Lumpur'} 'Order submitted'
$invoicePath=[regex]::Match($order.Text,'href="(/customer/invoices/[0-9]+)">View invoice').Groups[1].Value
if (!$invoicePath) { throw 'Created order has no invoice.' }
$null=Read-Page $public $invoicePath 'Download sample invoice'
$null=Read-Page $public "$invoicePath/download" 'Fictional invoice'
$tickets=Read-Page $public '/customer/tickets' 'Open a ticket'
$ticket=Submit $public $tickets '/customer/tickets' @{category_id=1;priority='Medium';subject='Nexora smoke support';description='Fictional support request.'} 'Support ticket opened.' 'attachment'
$null=Submit $public $ticket $ticket.Path @{body='Additional notes for the support team.'} 'Reply added.'
$asset=[regex]::Match($ticket.Text,'href="(/customer/attachments/[0-9]+/download)"').Groups[1].Value
if (!$asset) { throw 'Ticket attachment link missing.' }
$null=Read-Page $public $asset 'Fictional sample document'
$profile=Read-Page $public '/profile' 'Sign-in history'
$null=Submit $public $profile '/profile' @{intent='password';current_password=$accounts['smoke@nexora.example'];new_password=[guid]::NewGuid().ToString('N')} 'Password changed.'
$customer=Sign-In 'customer' '/login' 'Customer overview'
$null=Read-Page $customer '/customer/orders' 'Order reference'
'PASS customer registration and sign-in, role and ownership controls, basket, checkout, invoices, support and password change'

$employee=Sign-In 'employee' '/employee/login' 'Employee overview'
$null=Read-Page $employee '/employee/directory?department=1' 'Work email'
$docs=Read-Page $employee '/employee/documents' 'Document centre'
$docPath=[regex]::Match($docs.Text,'href="(/employee/documents/[0-9]+/download)"').Groups[1].Value
$null=Read-Page $employee $docPath 'Fictional internal document'
$tasks=Read-Page $employee '/employee/tasks' 'Assigned tasks'
$taskPath=[regex]::Match($tasks.Text,'href="(/employee/tasks/[0-9]+)"').Groups[1].Value
$task=Read-Page $employee $taskPath 'Due'
if ($task.Text.Contains('Mark complete')) { $null=Submit $employee $task $taskPath @{} 'Task completed.' }
$leave=Read-Page $employee '/employee/leave' 'Request leave'
$date=(Get-Date).AddDays(150+[Random]::new().Next(900)).ToString('yyyy-MM-dd')
$reason='Smoke leave '+[guid]::NewGuid().ToString('N')
$null=Submit $employee $leave '/employee/leave' @{type='Annual';starts_on=$date;ends_on=$date;reason=$reason} 'Leave request submitted.'
$manager=Sign-In 'manager' '/employee/login' 'Employee overview'
$approval=Read-Page $manager '/employee/approvals?q=Haziq' 'Leave approvals'
$approvalPath=[regex]::Match($approval.Text,'href="(/employee/approvals/[0-9]+)"').Groups[1].Value
$approval=Read-Page $manager $approvalPath $reason
$null=Submit $manager $approval $approvalPath @{status='Approved'} 'Decision saved.'
$hr=Sign-In 'hr' '/employee/login' 'Employee overview'
$null=Read-Page $hr '/employee/people' 'Employees'
$null=Read-Page $hr '/employee/leaves' 'Department leave records'
$finance=Sign-In 'finance' '/employee/login' 'Employee overview'
$null=Read-Page $finance '/employee/billing' 'Invoices'
$null=Read-Page $finance '/employee/expenses' 'Expense records'
$it=Sign-In 'it' '/employee/login' 'Employee overview'
$null=Read-Page $it '/employee/assets' 'Hostname'
$null=Read-Page $it '/employee/maintenance' 'Maintenance records'
$staffTicket=$ticket.Path.Replace('/customer/tickets','/employee/support')
$staffPage=Read-Page $it $staffTicket 'Additional notes'
$null=Submit $it $staffPage $staffTicket @{intent='status';status='In Progress'} 'Ticket status updated.'
'PASS five employee roles, directory, document download, task workflow, manager leave decision, billing, IT inventory and support status'

$admin=Sign-In 'admin' '/admin/login' 'Administration overview'
$null=Read-Page $admin '/admin' 'data-chart'
foreach ($module in @('users','roles','employees','customers','departments','products','categories','orders','invoices','tickets','documents','jobs','applications','announcements','news','enquiries','assets','maintenance','expenses','tasks','audit','settings','notifications')) {
    $null=Read-Page $admin "/admin/$module"
}
$null=Read-Page $admin '/admin/audit?q=order_created' 'order_created'
$docPage=Read-Page $admin '/admin/documents' 'Upload document'
$created=Submit $admin $docPage '/admin/documents' @{category_id=1;title='Local smoke document';description='Private sample document.';'roles[]'=2} 'Document saved.' 'document'
$null=Read-Page $admin "$($created.Path)/download" 'Fictional sample document'
$null=Submit $admin $created $created.Path @{intent='delete'} 'Document deleted.'
$category=Read-Page $admin '/admin/categories' 'Create record'
$label='Smoke category '+[guid]::NewGuid().ToString('N')
$created=Submit $admin $category '/admin/categories' @{name=$label;description='Fictional record.'} 'Record saved.'
$updated=Submit $admin $created $created.Path @{name=$label;description='Updated fictional record.'} 'Updated fictional record.'
$null=Submit $admin $updated $updated.Path @{intent='delete'} 'Record deleted.'
'PASS administration, database charts, audit records, document management and catalogue CRUD'

