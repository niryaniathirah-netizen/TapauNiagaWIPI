<?php
/*
 * contact.php - public "Contact Us" page (opened from the Contact link in the navbar and on the homepage).
 * Incoming data: none (GET). Anyone can open it: guests, students and vendors.
 * Tables read: none for the page itself. For a logged-in student, header.php reads cart + cart_item
 *              to show the cart count, so the database is connected only in that case.
 * Redirect: none.
 * Layout: heading + opening hours, then a white band with the address and customer-service details.
 */
require __DIR__ . '/includes/session.php';
require __DIR__ . '/includes/helpers.php';
if (($_SESSION['role'] ?? null) === 'student') {
    require __DIR__ . '/includes/db_connect.php';
}

$root       = '.';
$page_title = 'Contact us';
$active     = 'contact';
require __DIR__ . '/includes/header.php';
?>
<main>
  <section class="container py-5">
    <h1>Contact Us</h1>
    <p class="contact-lead">Our customer care team is open Monday to Friday, 9am to 5pm, and will get back to you as soon as possible.</p>
  </section>

  <section class="contact-band" aria-label="Contact details">
    <div class="container">
      <div class="row g-4">   <!-- g-4: gutter matches the container padding, so nothing sticks out on phones -->
        <div class="col-md-6">
          <h2>Address</h2>
          <address class="mb-0">
            FSKPM Niaga, Level 1,<br>
            Faculty of Cognitive Sciences and Human Development,<br>
            UNIMAS, Jalan Datuk Mohammad Musa,<br>
            94300 Kota Samarahan, Sarawak.
          </address>
        </div>
        <div class="col-md-6">
          <h2>Customer Services</h2>
          <p class="mb-0">
            Phone: <a href="tel:01234567891">012-34567891</a><br>
            Email: <a href="mailto:tapauniaga@example.com">tapauniaga@example.com</a><br>
            Monday to Friday<br>
            9:00 am - 5:00 pm
          </p>
        </div>
      </div>
    </div>
  </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
