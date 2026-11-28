TICO System
===========

This is the website I built for AL-Tarteel Investment Co. Ltd., a company in
Sudan that sells industrial poultry equipment (egg production, slaughtering and
feeding machines). It's a B2B online store written in PHP and running on XAMPP.

The main thing that makes it different from a normal shop is the pricing. Some
products have a fixed price and you can just buy them. Others are "request a
quote" only, where the customer sends an inquiry, the admin replies with a
price, and the customer can then accept it and pay. A lot of industrial gear is
priced per order like that, so I had to build the whole quote flow around it.

It also has Stripe for card payments, a refund system with a 14 day window, and
two kinds of chat (a small bot for visitors and a real live chat for logged in
customers). Prices are shown in SDG.


What you need to run it
-----------------------

- XAMPP (Apache + MySQL), PHP 7.4 or newer
- Composer (for the Stripe and PHPMailer libraries)
- A Stripe account, test keys are fine
- A Gmail account with an app password if you want the OTP/reset emails to work

One thing to watch out for: MySQL is set to run on port 3307, not the usual
3306. If your setup uses 3306 just change the port in config/database.php.


How to set it up
----------------

1. Drop the folder into your web root, e.g. c:\xampp\htdocs\TICO system

2. Start Apache and MySQL in XAMPP.

3. Make a database called tico_system and import database_complete_setup.sql.
   Then run the database_update_*.sql files on top of it (or the matching
   run_*_migration.php scripts). Those are the extra features I added later
   (refunds, reviews, tracking, the RFQ stuff, OTP, etc). Don't edit the main
   setup file to add columns, just add another update file like the rest.

4. Run "composer install" to pull in Stripe and PHPMailer.

5. Fill in the .env file at the root:

       STRIPE_SECRET_KEY=sk_test_...
       STRIPE_PUBLISHABLE_KEY=pk_test_...
       STRIPE_WEBHOOK_SECRET=whsec_...
       SMTP_HOST=smtp.gmail.com
       SMTP_PORT=587
       SMTP_USER=your gmail
       SMTP_PASS=your gmail app password

6. In Stripe, point a webhook at api/webhook.php and turn on the
   payment_intent.succeeded, payment_intent.payment_failed and
   charge.dispute.created events.

7. Open http://localhost/TICO system/index.php and you're good.


Folder layout
-------------

  config/      database and stripe setup
  api/         the JSON endpoints (cart, chat, rfq, payments, refunds, etc)
  admin/       the admin dashboard pages
  customer/    logged in customer pages (orders, rfq, tracking, receipt)
  includes/    shared header/footer
  assets/      css, js, images, brochures
  images/      uploaded product photos
  uploads/     refund proof photos and profile pictures
  vendor/      composer libraries
  *.sql        the database schema and migrations

The public pages (index.php, product.php, categories.php, cart.php,
checkout.php and so on) are all in the root, along with the login/register and
password reset pages.


How the main parts work
-----------------------

Login - everything goes through auth.php, which is the sliding login/register
panel. Passwords are hashed. When you sign up you're always a customer; admins
are made by promoting a user in admin/users.php. Password reset sends a 6 digit
code to your email that lasts 15 minutes.

Buying a fixed price product - add to cart, go to checkout, pay with Stripe. The
cart lives in the session so it clears when you log out. Stripe sends a webhook
back to confirm the payment and mark the order as paid.

Requesting a quote (the RFQ part) - this is the bigger feature. The customer
sends an inquiry from the product page, the admin opens admin/rfq.php and sends
back a price, the customer sees it in their account and accepts, and then
checkout uses that quoted price instead of the normal one. If they come back
later the product page gives them a Buy Now button so they don't have to ask
again.

Refunds - a customer can ask for a refund within 14 days of delivery and attach
up to 5 photos. The admin approves it in admin/refund_requests.php and if the
payment went through Stripe the refund is sent automatically, otherwise it gets
marked for manual processing.

Chat - there's a little rule based bot on the services page that collects the
visitor's name, email and what they're interested in. Separately there's a real
chat on product pages where logged in customers talk to staff (the admin
answers from admin/chats.php). Both just poll every few seconds, no websockets.

Admin panel - all the admin pages check that you're logged in as an admin
first. There's a dashboard with sales numbers and a chart, a product editor,
order and shipping management, the payments log, RFQ quoting, refunds, service
requests, user management and the chat.


Things to keep in mind
----------------------

- MySQL is on port 3307, not 3306.
- The UI says SDG but the Stripe code actually charges in myr. I left it like
  that because Stripe's SDG support is limited, just know it's there.
- The cart is session only, there's no saved cart in the database.
- There aren't CSRF tokens on the forms yet, it relies on the session cookie.
  Would be worth adding if this goes live for real.
- api/webhook.php has to read the request body before printing anything or
  Stripe's signature check fails. Don't put any output above it.
- The delivered date on an order is what the 14 day refund window counts from,
  so don't reset it.
- TICO_Chatbot_Training_Data.txt is just notes for the bot's answers, it isn't
  loaded by the code. The actual replies are written in api/shop_assist.php.
- The .env has test Stripe keys in it. Swap them out before any real use.


Other docs in here
------------------

I kept a few longer write ups while building this:

  TICO_SYSTEM_EXPLANATION.md       full breakdown of how everything fits together
  RFQ_WORKFLOW_IMPLEMENTATION.md   the quote workflow in detail
  ST implementation_plan.md        notes on the order tracking
  PRODUCT.md                       product notes


Testing payments
----------------

With XAMPP running and test keys in .env, use Stripe's test card
4242 4242 4242 4242 with any future date and any CVC to go through checkout.
