<?php
const SERVICES = [
    'managed-it' => ['Managed IT services', 'Keep teams productive with a single service desk, proactive endpoint monitoring and planned maintenance.', 'Endpoint management;Service desk coverage;Monthly service reviews'],
    'cybersecurity' => ['Cybersecurity solutions', 'Improve visibility across your estate and manage operational security consistently.', 'Security monitoring;Access reviews;Incident response planning'],
    'cloud' => ['Cloud computing', 'Plan and operate reliable cloud environments that suit your application and budget.', 'Migration planning;Cloud operations;Cost and access reviews'],
    'networking' => ['Enterprise networking', 'Connect offices, branches and distribution sites with resilient network infrastructure.', 'Campus networks;Managed Wi-Fi;Branch connectivity'],
    'data-protection' => ['Data protection', 'Make recovery predictable with scheduled backups and documented restoration responsibilities.', 'Backup administration;Restore exercises;Retention planning'],
    'technical-support' => ['Technical support', 'Give staff a clear route to get help and see who is handling their request.', 'Remote assistance;Incident triage;Device support'],
    'consulting' => ['IT consulting', 'Translate technology decisions into practical delivery plans and accountable milestones.', 'Technology roadmaps;Procurement advisory;Project planning'],
    'infrastructure' => ['Infrastructure management', 'Maintain business systems through change windows, asset tracking and regular capacity reviews.', 'Server operations;Asset lifecycle;Capacity planning'],
];
function serviceTiles(array $services): string {
    return capture(function () use ($services) {
        $icons = [
            'managed-it'=>'M4 5h16v12H4z M9 21h6m-3-4v4m-4-10 2 2 5-5',
            'cybersecurity'=>'M12 3 4 6v5a10 10 0 0 0 8 10 10 10 0 0 0 8-10V6z M8 12l3 3 5-6',
            'cloud'=>'M6 18h12a4 4 0 0 0 0-8 6 6 0 0 0-11-2 5 5 0 0 0-1 10z',
            'networking'=>'M9 3h6v6H9z M3 15h6v6H3z M15 15h6v6h-6z M12 9v3m-6 3v-3h12v3',
            'data-protection'=>'M5 8c0-2 3-3 7-3s7 1 7 3-3 3-7 3-7-1-7-3z M5 8v8c0 2 3 3 7 3s7-1 7-3V8',
            'technical-support'=>'M4 13v-2a8 8 0 0 1 16 0v2 M4 12h4v6H4z M16 12h4v6h-4z M20 18l-3 3h-5',
            'consulting'=>'M5 4h14v16H5z M8 16v-3m4 3v-5m4 5V8',
            'infrastructure'=>'M4 4h16v6H4z M4 14h16v6H4z M7 7h1m-1 10h1m3-10h5m-5 10h5'
        ];
        ?><div class="cards"><?php foreach ($services as $slug => [$name,$desc]): ?><article class="tile"><span class="service-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="<?=e($icons[$slug])?>"/></svg></span><h3><?=e($name)?></h3><p><?=e($desc)?></p><a href="/services/<?=e($slug)?>">View service →</a></article><?php endforeach; ?></div><?php
    });
}
function productImage(string $category): string {
    return '/assets/images/' . match ($category) {
        'Workstations','Software'=>'workstation.svg',
        'Laptops'=>'notebook.svg',
        'Wireless'=>'wireless.svg',
        'Storage','Servers','Power protection'=>'storage.svg',
        'Print equipment'=>'printer.svg',
        default=>'product.svg'
    };
}
function productTiles(array $products): string {
    return capture(function () use ($products) {
        if (!$products) { echo '<p>No products match your search.</p>'; return; }
        ?><div class="cards"><?php foreach ($products as $product): ?><article class="tile"><img src="<?=e(productImage($product['category']))?>" alt="" width="440" height="240"><p class="eyebrow"><?=e($product['category'])?></p><h3><a href="/products/<?=e($product['id'])?>"><?=e($product['name'])?></a></h3><p><?=e($product['description'])?></p><strong><?=money($product['price'])?></strong> · <span class="muted"><?=$product['stock'] ? 'In stock' : 'Out of stock'?></span></article><?php endforeach; ?></div><?php
    });
}
function home(): void {
    $products = rows('SELECT p.*,c.name AS category FROM products p JOIN product_categories c ON c.id=p.category_id WHERE featured=1 ORDER BY p.id LIMIT 3');
    $news = rows('SELECT * FROM news_articles WHERE published_on<=CURRENT_DATE ORDER BY published_on DESC,id DESC LIMIT 3');
    $numbers = ['Customer accounts' => scalar('SELECT COUNT(*) FROM customers'), 'Service departments' => scalar('SELECT COUNT(*) FROM departments'), 'Catalogue products' => scalar('SELECT COUNT(*) FROM products')];
    layout('Technology for Malaysian businesses', capture(function () use ($products,$news,$numbers) {
        ?><section class="hero"><div class="container hero-grid"><div><p class="eyebrow">Enterprise technology services</p><h1>Transforming businesses through <span>intelligent technology.</span></h1><p>Nexora Technologies helps Malaysian organisations manage infrastructure, protect business data and keep their teams connected.</p><div class="actions"><a class="btn btn-primary" href="/services">Explore our services</a><a class="btn btn-outline-light" href="/contact">Talk to our team</a></div></div><figure><img src="/assets/images/infrastructure.svg" alt="Illustration of connected enterprise infrastructure" width="650" height="520"></figure></div></section>
<section class="container section"><p class="eyebrow">What we do</p><h2>Technology services for daily operations</h2><?=serviceTiles(array_slice(SERVICES,0,4,true))?></section>
<section class="pale"><div class="container section"><h2>Built for Malaysian organisations</h2><?=stats($numbers)?><div class="cards spaced"><article class="tile"><h3>Retail and distribution</h3><p>Branch connectivity and consistent support across offices, shops and warehouses.</p></article><article class="tile"><h3>Professional services</h3><p>Managed workstations and data protection for teams that work with client information.</p></article><article class="tile"><h3>Manufacturing</h3><p>Coordinated maintenance windows and asset lifecycle planning for site operations.</p></article></div></div></section>
<section class="container section"><h2>Featured equipment</h2><?=productTiles($products)?><a class="btn btn-outline-primary spaced" href="/products">Browse all products</a></section>
<section class="pale"><div class="container section"><h2>From our clients</h2><div class="cards"><blockquote class="tile"><p>“We can see who owns each support request and when to expect the next update.”</p><cite>Farah Aziz, Meranti Office Group</cite></blockquote><blockquote class="tile"><p>“Nexora helped us bring a second warehouse online without interrupting order fulfilment.”</p><cite>Tan Jia Yi, Tanjung Supply Co.</cite></blockquote></div></div></section>
<section class="container section"><h2>Latest insights</h2><?=newsTiles($news)?></section>
<section class="cta"><div class="container"><p class="eyebrow">Start a conversation</p><h2>Tell us what your team needs</h2><a class="btn btn-light" href="/contact">Contact Nexora</a></div></section><?php
    }));
}
function catalogue(?int $id): void {
    $base = ' FROM products p JOIN product_categories c ON c.id=p.category_id';
    if ($id !== null) {
        $product = row('SELECT p.*,c.name AS category' . $base . ' WHERE p.id=?', [$id]) ?? abort(404);
        $related = rows('SELECT p.*,c.name AS category' . $base . ' WHERE p.category_id=? AND p.id<>? ORDER BY p.id LIMIT 3', [$product['category_id'],$id]);
        $user = actor();
        $purchase = $user && $user['role'] === 'customer' && $product['stock']
            ? form('/customer/basket', '<input type="hidden" name="product_id" value="' . $id . '">' . field('Quantity','quantity','number',1), 'Add to basket')
            : (!$user ? '<a href="/login">Sign in to order</a>' : '');
        layout($product['name'], heading($product['category'],$product['name'],$product['description']) . capture(function () use ($product,$related,$purchase) {
            ?><div class="container section"><div class="cards"><div class="tile"><img src="<?=e(productImage($product['category']))?>" alt="" width="440" height="240"></div><div class="panel"><p class="eyebrow"><?=e($product['sku'])?></p><h2><?=money($product['price'])?></h2><p><?=e($product['stock'])?> available</p><p class="text-block"><?=e($product['specifications'])?></p><?=$purchase?></div></div><h2 class="spaced">Related products</h2><?=productTiles($related)?></div><?php
        }));
        return;
    }
    $sorts = ['name'=>'p.name ASC','low'=>'p.price ASC','high'=>'p.price DESC','stock'=>'p.stock DESC'];
    $sort = is_string($_GET['sort'] ?? null) ? $_GET['sort'] : 'name';
    $category = max(0,(int) ($_GET['category'] ?? 0));
    $search = '%' . searchTerm() . '%';
    $where = ' WHERE (p.name LIKE ? OR p.sku LIKE ?)';
    $params = [$search,$search];
    if ($category) { $where .= ' AND p.category_id=?'; $params[] = $category; }
    $count = (int) scalar('SELECT COUNT(*)' . $base . $where,$params);
    $offset = (pageNumber()-1)*12;
    $products = rows('SELECT p.*,c.name AS category' . $base . $where . ' ORDER BY ' . ($sorts[$sort] ?? $sorts['name']) . ',p.id LIMIT 12 OFFSET ' . $offset,$params);
    layout('Product catalogue', heading('Equipment','Product catalogue','Find business hardware and software. Prices are listed in Malaysian ringgit.') .
        '<div class="container section">' . searchForm('Product name or SKU', selectField('Category','category',[0=>'All categories'] + options('product_categories','name'),$category) .
        selectField('Sort by','sort',['name'=>'Name','low'=>'Price, low to high','high'=>'Price, high to low','stock'=>'Availability'],$sort)) .
        productTiles($products) . pagination($count,12) . '</div>');
}
function newsTiles(array $articles): string {
    return capture(function () use ($articles) {
        if (!$articles) { echo '<p>No articles available.</p>'; return; }
        ?><div class="cards"><?php foreach ($articles as $article): ?><article class="tile"><p class="eyebrow"><?=e($article['category'])?> · <?=e($article['published_on'])?></p><h3><a href="/news/<?=e($article['slug'])?>"><?=e($article['title'])?></a></h3><p><?=e($article['summary'])?></p></article><?php endforeach; ?></div><?php
    });
}
function news(?string $slug): void {
    if ($slug !== null) {
        $item = row('SELECT * FROM news_articles WHERE slug=? AND published_on<=CURRENT_DATE',[$slug]) ?? abort(404);
        layout($item['title'], heading($item['category'],$item['title'],$item['summary']) . '<article class="container section reading"><p class="muted">' . e($item['published_on']) . '</p><p class="text-block">' . e($item['body']) . '</p><a href="/news">All insights</a></article>');
        return;
    }
    $categories = array_column(rows('SELECT DISTINCT category FROM news_articles ORDER BY category'),'category','category');
    $category = is_string($_GET['category'] ?? null) ? $_GET['category'] : '';
    $params = ['%' . searchTerm() . '%', $category, $category];
    $where = ' FROM news_articles WHERE published_on<=CURRENT_DATE AND title LIKE ? AND (? = \'\' OR category=?)';
    $offset = (pageNumber() - 1) * 9;
    layout('Insights', heading('Resources','Insights','Company updates, infrastructure notes and planned maintenance.') . '<div class="container section">' .
      searchForm('Article title',selectField('Category','category',[''=>'All categories']+$categories,$category)) .
      newsTiles(rows('SELECT *'.$where.' ORDER BY published_on DESC,id DESC LIMIT 9 OFFSET '.$offset,$params)) .
      pagination((int) scalar('SELECT COUNT(*)'.$where,$params),9) . '</div>');
}
function contact(string $method): void {
    if ($method === 'POST') {
        $id = insert('contact_enquiries',['name'=>required('name'),'company'=>input('company',255),'email'=>email(),'phone'=>input('phone',255),'subject'=>required('subject'),'message'=>required('message',10000)]);
        audit('contact_submitted','enquiry:' . $id,'create');
        redirect('/contact/received');
    }
    layout('Contact us', heading('Contact','Speak with Nexora','Tell us about your organisation and the support you need.') .
        '<div class="container section">' . form('/contact',field('Full name','name').field('Company name','company','text','',false).field('Email address','email','email').field('Telephone','phone','tel','',false).field('Subject','subject').field('Message','message','textarea'),'Send enquiry') . '</div>');
}
function careers(?int $jobId,string $method): void {
    $base = " FROM job_listings j JOIN departments d ON d.id=j.department_id WHERE j.status='Open'";
    if ($jobId === null) {
        layout('Careers',heading('Company','Careers at Nexora','Explore open roles in service delivery, operations and technology.') . '<div class="container section">' .
          table(rows('SELECT j.id,j.title,d.name AS department'.$base.' ORDER BY j.id'),['title'=>'Role','department'=>'Department'],fn($r)=>'/careers/'.$r['id']) . '</div>');
        return;
    }
    $job = row('SELECT j.*,d.name AS department'.$base.' AND j.id=?',[$jobId]) ?? abort(404);
    if ($method === 'POST') {
        $data = ['job_id'=>$jobId,'name'=>required('name'),'email'=>email(),'cover_note'=>required('cover_note',10000)];
        $file = upload('resume') ?? throw new DomainException('Attach a sample resume.');
        try { $id = insert('job_applications',$data+$file); }
        catch (Throwable $error) { discardUpload($file); throw $error; }
        audit('document_upload','job_application:'.$id,'create');
        redirect('/careers','Application received.');
    }
    layout($job['title'],heading($job['department'],$job['title'],$job['description']) . '<section class="container section"><h2>Apply for this role</h2><p>Use a fictional resume in PDF or plain text format.</p>' .
      form('/careers/'.$jobId,field('Full name','name').field('Email','email','email').field('Cover note','cover_note','textarea').field('Resume','resume','file'),'Submit application',true) . '</section>');
}
function information(string $page): void {
    $pages = [
        'about'=>['About Nexora','Technology operations for growing Malaysian organisations.', [
            'Our history'=>'Nexora began as a managed support team in 2016. In 2020 we added infrastructure delivery, and in 2024 our customer portal brought orders and service requests into one workspace.',
            'Mission and vision'=>'Make dependable technology operations accessible to growing organisations. We aim to be the long-term partner teams rely on as their infrastructure grows.',
            'How we work'=>'Clear ownership, documented changes and respect for customer data guide our work.',
            'Leadership'=>'Aina Rahman leads the business, Lim Wen Kit oversees service delivery, and Kavitha Nair heads technology operations.',
            'Milestones'=>'The team introduced standardised branch onboarding in 2022 and delivered a coordinated equipment refresh across the fictional Meranti Office Group in 2025.'
        ]],
        'faq'=>['Frequently asked questions','Help with orders, invoices and support.',[
            'How do I place an order?'=>'Create a client account and add in-stock products to your basket. Enter a delivery address and submit your order.',
            'Where are my invoices?'=>'Open Invoices in the client portal to view, print or download your invoice.',
            'How can I contact support?'=>'Open Support tickets in the client portal to create a request or reply to an existing case.'
        ]],
        'privacy'=>['Privacy policy','How this fictional service handles information.',[
            'Account and enquiry information'=>'The portal stores the account, delivery and support information submitted through its forms. Use fictional names, addresses and documents.',
            'Service records'=>'Activity records help administrators review account and business events. Administrators manage retention in the deployment environment.'
        ]],
        'terms'=>['Terms and conditions','Conditions for using the Nexora service.',[
            'Fictional transactions'=>'Orders and invoices illustrate business workflows. The portal does not collect payments and orders do not result in deliveries.',
            'Account use'=>'Use your own assigned account, keep it private and upload only sample documents.'
        ]],
    ];
    [$title,$intro,$sections] = $pages[$page];
    layout($title, heading('Nexora Technologies',$title,$intro) . capture(function () use ($sections) {
        ?><div class="container section reading"><?php foreach ($sections as $label=>$text): ?><section class="panel spaced"><h2><?=e($label)?></h2><p class="mb-0"><?=e($text)?></p></section><?php endforeach; ?></div><?php
    }));
}

