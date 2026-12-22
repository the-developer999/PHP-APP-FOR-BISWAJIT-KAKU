<?php
/**
 * SundarbanDelta – Tourism Website
 * index.php : page markup + booking/enquiry form handling
 */
session_start();

// ---------- Site data ----------
$site = [
    'name'  => 'SundarbanDelta',
    'phone' => '+91 98300 00000',
    'email' => 'hello@sundarbandelta.in',
    'address' => 'Godkhali Jetty, Gosaba, South 24 Parganas, West Bengal 743370',
];

$attractions = [
    ['title' => 'Sajnekhali Watch Tower', 'img' => 'assets/images/watch-tower.jpg', 'desc' => 'The most popular tower with a mangrove interpretation centre, crocodile pond and turtle hatchery.'],
    ['title' => 'Sudhanyakhali Watch Tower', 'img' => 'assets/images/tiger-riverbank.jpg', 'desc' => 'Known for frequent tiger sightings near its sweet-water pond, along with spotted deer and wild boar.'],
    ['title' => 'Dobanki Canopy Walk', 'img' => 'assets/images/canopy-walk.jpg', 'desc' => 'A half-kilometre caged canopy walkway, 20 ft above the forest floor, through dense mangrove.'],
    ['title' => 'Netidhopani Temple Ruins', 'img' => 'assets/images/temple-ruins.jpg', 'desc' => 'A 400-year-old Shiva temple steeped in the legend of Behula and Lakhindar.'],
    ['title' => 'Bonbibi Temple', 'img' => 'assets/images/bonbibi-temple.jpg', 'desc' => 'Shrine of the forest goddess worshipped by honey collectors and fishermen before they enter the jungle.'],
    ['title' => 'Bhagabatpur Crocodile Project', 'img' => 'assets/images/crocodile.jpg', 'desc' => 'Breeding centre for estuarine crocodiles and a great stop for families.'],
];

$packages = [
    ['id' => 'day',     'type' => 'short',  'title' => 'Day Trip from Kolkata',   'days' => '1 Day',          'price' => 2499,  'features' => ['AC pickup from Kolkata', 'Boat safari', 'Lunch on board', 'Sajnekhali visit']],
    ['id' => 'weekend', 'type' => 'short',  'title' => 'Weekend Mangrove Escape', 'days' => '2 Days / 1 Night','price' => 5499,  'features' => ['Eco-resort stay', 'All meals', '2 watch towers', 'Village cultural evening']],
    ['id' => 'classic', 'type' => 'long',   'title' => 'Classic Tiger Trail',     'days' => '3 Days / 2 Nights','price' => 8999, 'features' => ['Eco-resort stay', 'Dobanki canopy walk', 'Guided bird walk', 'Forest permits included']],
    ['id' => 'luxury',  'type' => 'luxury', 'title' => 'Luxury Houseboat Cruise', 'days' => '3 Days / 2 Nights','price' => 18999,'features' => ['Private cabin houseboat', 'Chef-cooked Bengali meals', 'Netidhopani & Dobanki', 'Naturalist guide']],
];

$testimonials = [
    ['name' => 'Priya S., Bengaluru', 'text' => 'We saw a tiger swim across the creek at Sudhanyakhali. The guides were patient and knowledgeable. Unforgettable!'],
    ['name' => 'Mark T., London',     'text' => 'The houseboat was spotless and the food was the best fish curry I have ever had. Very well organised.'],
    ['name' => 'Rahul & Ananya, Kolkata', 'text' => 'Perfect weekend getaway. The village evening with Bonbibi folk songs was a highlight.'],
];

// ---------- CSRF token ----------
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function e($str) { return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8'); }

// ---------- Booking form handling ----------
$errors = [];
$success = false;
$old = ['name' => '', 'email' => '', 'phone' => '', 'package' => '', 'date' => '', 'guests' => '2', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['booking'])) {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        $errors['form'] = 'Your session expired. Please try again.';
    }
    // Honeypot spam trap
    if (!empty($_POST['website'])) {
        $errors['form'] = 'Spam detected.';
    }

    foreach ($old as $k => $v) {
        $old[$k] = trim($_POST[$k] ?? '');
    }

    if ($old['name'] === '' || mb_strlen($old['name']) > 100) $errors['name'] = 'Please enter your name.';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL))      $errors['email'] = 'Please enter a valid email.';
    if (!preg_match('/^[0-9+\-\s]{8,15}$/', $old['phone']))      $errors['phone'] = 'Please enter a valid phone number.';
    if (!in_array($old['package'], array_column($packages, 'id'), true)) $errors['package'] = 'Please choose a package.';
    $d = DateTime::createFromFormat('Y-m-d', $old['date']);
    if (!$d || $d < new DateTime('today'))                       $errors['date'] = 'Please choose a future date.';
    $g = filter_var($old['guests'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 30]]);
    if ($g === false)                                            $errors['guests'] = 'Guests must be between 1 and 30.';
    if (mb_strlen($old['message']) > 1000)                       $errors['message'] = 'Message is too long.';

    if (!$errors) {
        // Save enquiry to CSV (keep the data folder outside public access in production)
        $dir = __DIR__ . '/data';
        if (!is_dir($dir)) mkdir($dir, 0750, true);
        $fp = fopen($dir . '/bookings.csv', 'a');
        if ($fp) {
            fputcsv($fp, [date('c'), $old['name'], $old['email'], $old['phone'], $old['package'], $old['date'], $old['guests'], $old['message']]);
            fclose($fp);
        }

        // Email notification (requires a configured mail server)
        $subject = 'New booking enquiry – ' . $old['name'];
        $body = "Name: {$old['name']}\nEmail: {$old['email']}\nPhone: {$old['phone']}\nPackage: {$old['package']}\nDate: {$old['date']}\nGuests: {$old['guests']}\n\n{$old['message']}";
        @mail($site['email'], $subject, $body, 'Reply-To: ' . $old['email']);

        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        $success = true;
        $old = array_map(fn() => '', $old);
        $old['guests'] = '2';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($site['name']) ?> – Sundarbans Tours, Tiger Safari & Houseboat Cruises</title>
    <meta name="description" content="Explore the Sundarbans, home of the Royal Bengal Tiger. Boat safaris, eco-resorts, houseboat cruises and guided tours from Kolkata.">
    <meta name="theme-color" content="#0d2b1f">
    <link rel="icon" type="image/svg+xml" href="assets/images/logo.svg">
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= e($site['name']) ?> – Sundarbans Tiger Safari & Houseboat Tours">
    <meta property="og:description" content="Boat safaris, eco-resorts and luxury houseboat cruises in the world's largest mangrove forest.">
    <meta property="og:image" content="assets/images/tiger-riverbank.jpg">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="canonical" href="https://<?= e($_SERVER['HTTP_HOST'] ?? 'sundarbandelta.in') ?>/">
    <script type="application/ld+json">
    <?= json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'TravelAgency',
        'name' => $site['name'],
        'telephone' => $site['phone'],
        'email' => $site['email'],
        'address' => ['@type' => 'PostalAddress', 'streetAddress' => $site['address'], 'addressRegion' => 'West Bengal', 'addressCountry' => 'IN'],
        'aggregateRating' => ['@type' => 'AggregateRating', 'ratingValue' => '4.9', 'reviewCount' => '1280'],
        'makesOffer' => array_map(fn($p) => ['@type' => 'Offer', 'name' => $p['title'], 'price' => $p['price'], 'priceCurrency' => 'INR'], $packages),
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="preloader" id="preloader"><img class="paw" src="assets/images/logo.svg" alt="" width="72" height="72"><p>Entering the mangroves…</p></div>
<div class="progress-bar" id="progressBar"></div>

<!-- Header -->
<header class="header" id="header">
    <div class="container nav-wrap">
        <a href="#home" class="logo logo-word" aria-label="SundarbanDelta home">
            <span class="logo-name">Sundarban<em>Delta</em></span>
            <span class="logo-tag">Mangrove Expeditions</span>
        </a>
        <button class="nav-toggle" id="navToggle" aria-label="Open menu" aria-expanded="false">
            <span></span><span></span><span></span>
        </button>
        <nav class="nav" id="nav">
            <a href="#home">Home</a>
            <a href="#about">About</a>
            <a href="#attractions">Attractions</a>
            <a href="#packages">Packages</a>
            <a href="#gallery">Gallery</a>
            <a href="#faq">FAQ</a>
            <a href="#booking" class="btn btn-sm">Book Now</a>
        </nav>
    </div>
</header>

<!-- Hero -->
<section class="hero" id="home">
    <video class="hero-video" autoplay muted loop playsinline poster="assets/images/hero-crocodile.jpg">
        <source src="assets/hero-crocodile.mp4" type="video/mp4">
    </video>
    <div class="hero-overlay"></div>
    <div class="container hero-content">
        <p class="eyebrow">UNESCO World Heritage Site</p>
        <h1>Into the Land of the<br><em>Royal Bengal Tiger</em></h1>
        <p class="lead">Cruise the world's largest mangrove forest, spot tigers from ancient watch towers and fall asleep to the sound of the tides.</p>
        <div class="rating-strip">★★★★★ <span>4.9 / 5 from 1,280+ travellers · Govt. of West Bengal registered operator</span></div>
        <div class="hero-actions">
            <a href="#packages" class="btn">Explore Packages</a>
            <a href="#about" class="btn btn-outline">Discover More</a>
        </div>
    </div>
    <form class="quick-book container" action="#booking" id="quickBook">
        <div><label for="qbPackage">Experience</label>
            <select id="qbPackage">
                <?php foreach ($packages as $p): ?><option value="<?= e($p['id']) ?>"><?= e($p['title']) ?></option><?php endforeach; ?>
            </select></div>
        <div><label for="qbDate">Travel date</label><input type="date" id="qbDate" min="<?= date('Y-m-d') ?>"></div>
        <div><label for="qbGuests">Guests</label><input type="number" id="qbGuests" min="1" max="30" value="2"></div>
        <button type="submit" class="btn">Check Availability</button>
    </form>
    <a href="#about" class="scroll-down" aria-label="Scroll down"></a>
</section>

<!-- Stats -->
<section class="stats">
    <div class="container stats-grid">
        <div class="stat"><span class="counter" data-target="10000">0</span><small>sq km of mangroves</small></div>
        <div class="stat"><span class="counter" data-target="100">0</span><small>Royal Bengal Tigers</small></div>
        <div class="stat"><span class="counter" data-target="250">0</span><small>bird species</small></div>
        <div class="stat"><span class="counter" data-target="5000">0</span><small>happy travellers</small></div>
    </div>
</section>

<!-- Why us -->
<section class="section why">
    <div class="container">
        <div class="section-head reveal">
            <p class="eyebrow">Why travel with us</p>
            <h2>Crafted by people who grew up on these rivers</h2>
        </div>
        <div class="why-grid">
            <div class="why-card reveal"><span>🛥️</span><h3>Private, licensed boats</h3><p>Coast-guard certified vessels with life jackets, first-aid and clean washrooms on board.</p></div>
            <div class="why-card reveal"><span>🧭</span><h3>Expert naturalists</h3><p>Forest-trained guides who read pugmarks, bird calls and tides — not just a script.</p></div>
            <div class="why-card reveal"><span>🌱</span><h3>Community &amp; eco-first</h3><p>Local hosts, plastic-free boats and a share of every booking funds village schools.</p></div>
            <div class="why-card reveal"><span>💳</span><h3>Transparent pricing</h3><p>Permits, guide and meals included. No hidden charges, free changes up to 7 days before.</p></div>
        </div>
    </div>
</section>

<!-- About -->
<section class="section about" id="about">
    <div class="container about-grid">
        <div class="about-img reveal">
            <img src="assets/images/boat-creek.jpg" alt="Boat sailing through mangrove creeks" loading="lazy">
        </div>
        <div class="about-text reveal">
            <p class="eyebrow">About the Sundarbans</p>
            <h2>Where the rivers meet the sea</h2>
            <p>Spread across India and Bangladesh at the delta of the Ganga, Brahmaputra and Meghna, the Sundarbans is a maze of tidal waterways, mudflats and mangrove islands. It is the only mangrove forest in the world inhabited by tigers.</p>
            <p>Beyond the big cat, the forest is home to saltwater crocodiles, Gangetic dolphins, spotted deer, king cobras and hundreds of birds — and to the island villages whose people have lived alongside it for centuries.</p>
            <ul class="check-list">
                <li>Licensed naturalist guides</li>
                <li>Forest permits handled for you</li>
                <li>Eco-friendly, community-run stays</li>
            </ul>
        </div>
    </div>
</section>

<!-- Attractions -->
<section class="section attractions" id="attractions">
    <div class="container">
        <div class="section-head reveal">
            <p class="eyebrow">Must-see places</p>
            <h2>Top Attractions</h2>
        </div>
        <div class="card-grid">
            <?php foreach ($attractions as $a): ?>
            <article class="card reveal">
                <div class="card-img"><img src="<?= e($a['img']) ?>" alt="<?= e($a['title']) ?>" loading="lazy"></div>
                <div class="card-body">
                    <h3><?= e($a['title']) ?></h3>
                    <p><?= e($a['desc']) ?></p>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Packages -->
<section class="section packages" id="packages">
    <div class="container">
        <div class="section-head reveal">
            <p class="eyebrow">Plan your trip</p>
            <h2>Tour Packages</h2>
        </div>
        <div class="filters" role="tablist">
            <button class="filter active" data-filter="all">All</button>
            <button class="filter" data-filter="short">Short Trips</button>
            <button class="filter" data-filter="long">Multi-day</button>
            <button class="filter" data-filter="luxury">Luxury</button>
        </div>
        <div class="package-grid">
            <?php foreach ($packages as $p): ?>
            <div class="package reveal" data-type="<?= e($p['type']) ?>">
                <span class="badge"><?= e($p['days']) ?></span>
                <h3><?= e($p['title']) ?></h3>
                <p class="price">₹<?= number_format($p['price']) ?> <small>/ person</small></p>
                <ul>
                    <?php foreach ($p['features'] as $f): ?><li><?= e($f) ?></li><?php endforeach; ?>
                </ul>
                <a href="#booking" class="btn btn-block book-btn" data-package="<?= e($p['id']) ?>">Book this tour</a>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Best time -->
<section class="section season">
    <div class="container season-grid">
        <div class="season-card reveal"><h3>❄️ Oct – Mar</h3><p><strong>Best season.</strong> Pleasant weather, calm rivers and the best chance of wildlife sightings.</p></div>
        <div class="season-card reveal"><h3>☀️ Apr – Jun</h3><p><strong>Hot & humid.</strong> Fewer crowds; tigers come to sweet-water ponds more often.</p></div>
        <div class="season-card reveal"><h3>🌧️ Jul – Sep</h3><p><strong>Monsoon.</strong> Lush and dramatic, but some river routes may close.</p></div>
    </div>
</section>

<!-- Gallery -->
<section class="section gallery" id="gallery">
    <div class="container">
        <div class="section-head reveal">
            <p class="eyebrow">Moments from the wild</p>
            <h2>Gallery</h2>
        </div>
        <div class="gallery-grid">
            <?php
            $gallery = [
                ['tiger-riverbank', 'Royal Bengal tiger on a mangrove riverbank'],
                ['spotted-deer',    'Herd of spotted deer at the forest edge'],
                ['boat-creek',      'Tourist launch cruising at sunrise'],
                ['crocodile',       'Estuarine crocodile basking on the mudflat'],
                ['canopy-walk',     'Dobanki canopy walkway'],
                ['temple-ruins',    'Netidhopani temple ruins'],
            ];
            foreach ($gallery as $i => [$file, $alt]): ?>
            <button class="gallery-item reveal" data-full="assets/images/<?= e($file) ?>.jpg" aria-label="Open photo: <?= e($alt) ?>">
                <img src="assets/images/<?= e($file) ?>.jpg" alt="<?= e($alt) ?>" loading="lazy">
            </button>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Lightbox -->
<div class="lightbox" id="lightbox" aria-hidden="true">
    <button class="lb-close" aria-label="Close">&times;</button>
    <button class="lb-prev" aria-label="Previous">&#10094;</button>
    <img src="" alt="Enlarged gallery photo">
    <button class="lb-next" aria-label="Next">&#10095;</button>
</div>

<!-- Testimonials -->
<section class="section testimonials">
    <div class="container">
        <div class="section-head reveal">
            <p class="eyebrow">Traveller stories</p>
            <h2>What our guests say</h2>
        </div>
        <div class="slider" id="slider">
            <?php foreach ($testimonials as $i => $t): ?>
            <blockquote class="slide<?= $i === 0 ? ' active' : '' ?>">
                <p>“<?= e($t['text']) ?>”</p>
                <cite>— <?= e($t['name']) ?></cite>
            </blockquote>
            <?php endforeach; ?>
            <div class="dots">
                <?php foreach ($testimonials as $i => $t): ?>
                <button class="dot<?= $i === 0 ? ' active' : '' ?>" data-index="<?= $i ?>" aria-label="Show testimonial <?= $i + 1 ?>"></button>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<!-- FAQ -->
<section class="section faq" id="faq">
    <div class="container faq-wrap">
        <div class="section-head reveal">
            <p class="eyebrow">Good to know</p>
            <h2>Frequently asked questions</h2>
        </div>
        <?php
        $faqs = [
            ['How do I reach the Sundarbans from Kolkata?', 'Our AC vehicle picks you up in Kolkata and drives about 3 hours to Godkhali jetty, where your boat waits. Pickup from Howrah or Sealdah station can also be arranged.'],
            ['Are tiger sightings guaranteed?', 'No honest operator can guarantee it — the tigers are wild. Our routes cover the towers with the highest recent sighting rates, and guests also regularly see crocodiles, deer, monitor lizards and kingfishers.'],
            ['Is it safe for children and senior citizens?', 'Yes. Boats are stable with covered decks, and all visits are from fenced watch towers. We adjust the pace for families and older travellers.'],
            ['What documents do I need?', 'A government photo ID for every guest (passport and visa for foreign nationals). We arrange all forest permits in advance.'],
            ['What is your cancellation policy?', 'Free cancellation up to 7 days before travel, 50% refund up to 72 hours before. Trips cancelled due to weather or forest department orders are fully refunded.'],
        ];
        foreach ($faqs as $i => $f): ?>
        <div class="faq-item reveal">
            <button class="faq-q" aria-expanded="false" aria-controls="faq<?= $i ?>"><?= e($f[0]) ?><span>+</span></button>
            <div class="faq-a" id="faq<?= $i ?>"><p><?= e($f[1]) ?></p></div>
        </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- Booking -->
<section class="section booking" id="booking">
    <div class="container booking-grid">
        <div class="booking-info reveal">
            <p class="eyebrow">Get in touch</p>
            <h2>Book your Sundarban adventure</h2>
            <p>Send us your details and our team will confirm availability and pricing within 24 hours.</p>
            <ul class="contact-list">
                <li>📞 <a href="tel:<?= e(preg_replace('/\s+/', '', $site['phone'])) ?>"><?= e($site['phone']) ?></a></li>
                <li>✉️ <a href="mailto:<?= e($site['email']) ?>"><?= e($site['email']) ?></a></li>
                <li>📍 <?= e($site['address']) ?></li>
            </ul>
        </div>

        <form class="booking-form reveal" id="bookingForm" method="post" action="#booking" novalidate>
            <?php if ($success): ?>
                <div class="alert success">Thank you! Your enquiry has been received. We'll be in touch within 24 hours.</div>
            <?php elseif (!empty($errors['form'])): ?>
                <div class="alert error"><?= e($errors['form']) ?></div>
            <?php endif; ?>

            <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
            <input type="hidden" name="booking" value="1">
            <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off">

            <div class="field">
                <label for="name">Full name</label>
                <input type="text" id="name" name="name" value="<?= e($old['name']) ?>" required>
                <small class="error-msg"><?= e($errors['name'] ?? '') ?></small>
            </div>
            <div class="row">
                <div class="field">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="<?= e($old['email']) ?>" required>
                    <small class="error-msg"><?= e($errors['email'] ?? '') ?></small>
                </div>
                <div class="field">
                    <label for="phone">Phone</label>
                    <input type="tel" id="phone" name="phone" value="<?= e($old['phone']) ?>" required>
                    <small class="error-msg"><?= e($errors['phone'] ?? '') ?></small>
                </div>
            </div>
            <div class="field">
                <label for="package">Package</label>
                <select id="package" name="package" required>
                    <option value="">Select a package</option>
                    <?php foreach ($packages as $p): ?>
                    <option value="<?= e($p['id']) ?>" data-price="<?= (int)$p['price'] ?>" <?= $old['package'] === $p['id'] ? 'selected' : '' ?>>
                        <?= e($p['title']) ?> (<?= e($p['days']) ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
                <small class="error-msg"><?= e($errors['package'] ?? '') ?></small>
            </div>
            <div class="row">
                <div class="field">
                    <label for="date">Travel date</label>
                    <input type="date" id="date" name="date" value="<?= e($old['date']) ?>" min="<?= date('Y-m-d') ?>" required>
                    <small class="error-msg"><?= e($errors['date'] ?? '') ?></small>
                </div>
                <div class="field">
                    <label for="guests">Guests</label>
                    <input type="number" id="guests" name="guests" min="1" max="30" value="<?= e($old['guests']) ?>" required>
                    <small class="error-msg"><?= e($errors['guests'] ?? '') ?></small>
                </div>
            </div>
            <div class="field">
                <label for="message">Message (optional)</label>
                <textarea id="message" name="message" rows="3"><?= e($old['message']) ?></textarea>
                <small class="error-msg"><?= e($errors['message'] ?? '') ?></small>
            </div>
            <p class="estimate" id="estimate"></p>
            <button type="submit" class="btn btn-block">Send Enquiry</button>
        </form>
    </div>
</section>

<!-- Footer -->
<footer class="footer">
    <div class="container footer-grid">
        <div>
            <a href="#home" class="logo" aria-label="SundarbanDelta home"><img src="assets/images/logo.svg" alt="" width="44" height="44"><span class="logo-text">Sundarban<span>Delta</span></span></a>
            <p>Responsible tours into the world's largest mangrove forest since 2012.</p>
        </div>
        <div>
            <h4>Quick links</h4>
            <a href="#attractions">Attractions</a>
            <a href="#packages">Packages</a>
            <a href="#gallery">Gallery</a>
            <a href="#booking">Contact</a>
        </div>
        <div>
            <h4>Travel tips</h4>
            <p>Carry a valid photo ID for forest permits. Wear muted colours, keep noise low and never litter in the forest.</p>
        </div>
    </div>
    <p class="copyright">&copy; <?= date('Y') ?> <?= e($site['name']) ?>. All rights reserved.</p>
</footer>

<a class="whatsapp" href="https://wa.me/<?= e(preg_replace('/\D+/', '', $site['phone'])) ?>?text=<?= rawurlencode('Hi! I would like to plan a Sundarban trip.') ?>" target="_blank" rel="noopener" aria-label="Chat on WhatsApp">
    <svg viewBox="0 0 32 32" width="28" height="28" fill="#fff" aria-hidden="true"><path d="M16 3C9 3 3.3 8.6 3.3 15.6c0 2.5.7 4.8 2 6.8L3 29l6.8-2.2c1.9 1 4 1.6 6.2 1.6 7 0 12.7-5.7 12.7-12.7S23 3 16 3zm0 23.2c-2 0-4-.6-5.6-1.6l-.4-.2-4 1.3 1.3-3.9-.3-.4c-1.2-1.7-1.8-3.7-1.8-5.8C5.2 9.7 10 5 16 5s10.8 4.8 10.8 10.7S22 26.2 16 26.2zm5.9-8c-.3-.2-1.9-1-2.2-1-.3-.1-.5-.2-.7.2-.2.3-.8 1-1 1.2-.2.2-.4.2-.7.1-.3-.2-1.4-.5-2.6-1.6-1-.9-1.6-1.9-1.8-2.2-.2-.3 0-.5.1-.7l.5-.6c.2-.2.2-.4.3-.6.1-.2 0-.4 0-.6l-1-2.4c-.3-.6-.5-.5-.7-.5h-.6c-.2 0-.6.1-.9.4-.3.3-1.2 1.1-1.2 2.8s1.2 3.2 1.4 3.5c.2.2 2.4 3.6 5.7 5 .8.4 1.4.6 1.9.7.8.3 1.5.2 2.1.1.6-.1 1.9-.8 2.2-1.5.3-.7.3-1.4.2-1.5-.1-.2-.3-.3-.6-.4z"/></svg>
</a>
<button class="to-top" id="toTop" aria-label="Back to top">↑</button>

<script src="script.js"></script>
</body>
</html>
