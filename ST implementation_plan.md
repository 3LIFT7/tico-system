# Goal Description

The objective is to enhance the post-purchase experience by providing customers with a downloadable payment receipt and an order tracking page. Additionally, we need to provide the admin team with the capability to manage these orders, update shipping statuses, and provide tracking numbers.

## Proposed Changes

### Database Changes
Add new columns to the `orders` table to track shipping information.
#### [NEW] `database_update_tracking.sql`
Create a migration script to add the following columns to the `orders` table:
- `shipping_address` (TEXT): To store the address collected during checkout.
- `shipping_status` (ENUM): 'Pending', 'Processing', 'Shipped', 'Delivered' (Default: 'Pending').
- `tracking_number` (VARCHAR): For the courier tracking ID.
- `tracking_url` (VARCHAR): A direct link to track the package.

---

### Core Checkout Integration
Ensure the shipping address collected during the checkout process is securely saved to the `orders` table.

#### [MODIFY] `checkout.php`
- Update the `INSERT INTO orders` SQL query to include the `shipping_address` field.

#### [MODIFY] `customer/checkout_rfq.php`
- Update the `INSERT INTO orders` SQL query to include the `shipping_address` field.

---

### Customer Dashboard & Post-Purchase UI
Create the new pages for the customer to view their receipt and track their order.

#### [MODIFY] `customer/order_success.php`
- Remove the crossed-out "My RFQs" button.
- Add a "Track Order" button that links to `track_order.php?order_id=X`.
- Add a "Download Receipt" button that links to `receipt.php?order_id=X`.

#### [NEW] `customer/track_order.php`
- Create a visual order tracking page.
- Query the `orders` and `order_items` tables to display the purchased products and shipping address.
- Implement a visual timeline (Progress Bar) reflecting the `shipping_status` (Pending -> Processing -> Shipped -> Delivered).
- Display the `tracking_number` and `tracking_url` if provided by the admin.

#### [NEW] `customer/receipt.php`
- Create a clean, printable invoice/receipt layout containing the TICO logo, order details, date, amount paid, and shipping address.
- Include a Javascript `window.print()` trigger so the user can easily save it as a PDF or print it upon opening.

#### [MODIFY] `profile.php`
- Add an "Order History" or "My Orders" tab/section.
- Query and display all orders associated with the logged-in user.
- Add "Track Order" and "Download Receipt" buttons for each order in the list.

---

### Admin Portal
Create the interface for administrators to manage all placed orders and update their progress.

#### [NEW] `admin/orders.php`
- Create a comprehensive admin page to list all orders (including Customer Details, Total Amount, Date, and Payment Status).
- Implement an "Update Status" modal/action to allow the admin to:
  - Change the `shipping_status`.
  - Input a `tracking_number`.
  - Input a `tracking_url`.

#### [MODIFY] `admin/includes/sidebar.php`
- Add a new "Orders" menu link to navigate to `orders.php`.

## Verification Plan

### Automated/Manual Testing
1. **Database Migration:** Run the `database_update_tracking.sql` script and verify the schema changes.
2. **Checkout Flow:** Place a dummy order and verify that the `shipping_address` successfully persists to the database.
3. **Success Page:** Check `order_success.php` for the new "Track Order" and "Download Receipt" buttons.
4. **Receipt Generation:** Click "Download Receipt" and ensure the printable layout displays correct data.
5. **Admin Management:** Log in as Admin, navigate to "Orders", and update the order status to "Shipped" with a dummy tracking number.
6. **Order Tracking:** Navigate back to the customer's "Track Order" page and verify the visual timeline updates to "Shipped" and displays the tracking number.
