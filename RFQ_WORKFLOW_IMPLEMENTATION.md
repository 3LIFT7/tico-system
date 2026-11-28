# RFQ Workflow Implementation - Complete

## Overview

This implementation adds a complete Request for Quotation (RFQ) workflow to the TICO system, enabling:
1. **Admins** to set approximate prices on RFQ products
2. **Customers** to submit RFQs (login required)
3. **Admins** to respond with formal quotes including pricing
4. **Customers** to accept quotes and purchase products via "Buy Now"

---

## Database Migration Required

**IMPORTANT:** Before using the new features, you must execute the database migration:

```bash
# Via phpMyAdmin or MySQL CLI
mysql -u root -p tico_system < database_update_rfq_workflow.sql
```

Or manually run the SQL in `database_update_rfq_workflow.sql` which:
- Adds `approximate_price` column to `products` table
- Adds `user_id` and `status` columns to `rfqs` table
- Creates `rfq_responses` table for quote management
- Creates `order_items` table for proper order structure
- Adds `rfq_response_id` to `orders` table

---

## Files Created

| File | Purpose |
|------|---------|
| `database_update_rfq_workflow.sql` | Database migration script |
| `api/rfq_response_api.php` | API for quote submissions and actions |
| `customer/my_rfq.php` | Customer RFQ dashboard |
| `customer/checkout_rfq.php` | Checkout for quoted RFQ orders |
| `customer/order_success.php` | Order confirmation page |

---

## Files Modified

| File | Changes |
|------|---------|
| `admin/products.php` | Added approximate_price field in pricing step |
| `admin/rfq.php` | Complete rewrite - now shows customer RFQs with quote functionality |
| `product.php` | Shows approximate prices, requires login for RFQ, adds Buy Now for accepted quotes |
| `submit_rfq.php` | Now requires login, links RFQ to user_id |
| `checkout.php` | Updated to use order_items table |
| `profile.php` | Added "My RFQs" quick action link |

---

## How It Works

### 1. Admin Sets Approximate Price (Optional)

1. Go to **Admin Dashboard > Products > Add/Edit Product**
2. Select **RFQ Only** as the price type
3. A new field "Approximate Price / Target Price" appears
4. Enter an estimated price (e.g., RM 5,000)
5. Save the product

**Result:** Customers will see "Estimated: RM 5,000" on the product page.

---

### 2. Customer Submits RFQ (Login Required)

1. Customer visits an RFQ product page
2. Clicks **"Send Inquiry"** button
3. If not logged in, sees a login/register prompt
4. If logged in, form pre-fills their name and email
5. Enters quantity and message, submits

**Result:** RFQ is saved with status "Pending" and linked to the customer's account.

---

### 3. Admin Responds with Quote

1. Go to **Admin Dashboard > RFQs** (now shows customer RFQs)
2. Click **"View & Quote"** on any RFQ
3. See customer details, quantity, and message
4. In the "Send Quote Response" section:
    - Enter **Quoted Price** (e.g., RM 4,500)
   - Set **Valid Until** date
   - Add optional notes
5. Click **"Send Quote"**

**Result:** Quote is sent, RFQ status changes to "Responded".

---

### 4. Customer Accepts Quote & Purchases

1. Customer goes to **"My RFQs"** (link in header or profile)
2. Sees their RFQ with the quote response
3. Clicks **"Accept & Buy Now"**
4. Redirected to checkout with quoted price pre-filled
5. Enters shipping details and confirms order

**Result:** Order is created with "Paid" status, RFQ is marked as "Closed".

---

### 5. Buy Now on Product Page

If a customer has an **accepted quote** for an RFQ product:
- The product page shows a **"Buy Now"** button
- Clicking it goes directly to checkout with the quoted price

---

## Customer RFQ Dashboard Features

The `customer/my_rfq.php` page shows:
- All submitted RFQs with status (Pending, Responded, Accepted, Rejected, Closed)
- Quote responses from admins with:
  - Quoted price
  - Valid until date
  - Admin notes
- Actions:
  - **Accept & Buy Now** for pending quotes
  - **Reject** for unwanted quotes
  - **Buy Now** for accepted quotes
  - Expired quote notice

---

## Admin RFQ Management Features

The updated `admin/rfq.php` shows:
- All customer RFQs (from `rfqs` table, not orders)
- Filter by status (Pending, Responded, Accepted, Rejected, Closed)
- View RFQ details modal with:
  - Customer contact info
  - Product details
  - Quantity and message
  - Quote history
- Send new quote response form
- Update RFQ status
- View product link

---

## Order Flow Summary

```
Customer                    Admin                       System
   |                          |                            |
   |-- Browse RFQ Product ----|                            |
   |                          |                            |
   |-- Submit RFQ (login) --->|                            |
   |                          |                            |
   |                          |-- View RFQ in Dashboard ---|
   |                          |                            |
   |                          |-- Send Quote ------------->|
   |                          |                            |
   |<-- Notification (email) -|                            |
   |                          |                            |
   |-- View Quote in My RFQs -|                            |
   |                          |                            |
   |-- Accept Quote ----------|                            |
   |                          |                            |
   |-- Checkout (quoted price)|                            |
   |                          |                            |
   |                          |-- Order Created ---------->|
   |                          |                            |
   |<-- Order Confirmation ---|                            |
```

---

## Testing Checklist

### Admin Side
- [ ] Create/edit RFQ product with approximate price
- [ ] View customer RFQs in Admin > RFQs
- [ ] Send a quote response with price and validity
- [ ] View quote history in RFQ details

### Customer Side
- [ ] Submit RFQ while logged in
- [ ] View RFQ in "My RFQs" dashboard
- [ ] Accept a quote and proceed to checkout
- [ ] Complete purchase with quoted price
- [ ] See "Buy Now" on product page for accepted quotes

---

## API Endpoints

### `api/rfq_response_api.php`

| Action | Method | Parameters | Description |
|--------|--------|------------|-------------|
| `send_quote` | POST | rfq_id, quoted_price, valid_until, notes | Admin sends quote |
| `update_quote_status` | POST | response_id, status | Update quote status |
| `accept_quote` | POST | response_id | Customer accepts quote |
| `reject_quote` | POST | response_id | Customer rejects quote |

---

## Database Schema

### `rfq_responses` Table
```sql
response_id (PK)
rfq_id (FK -> rfqs)
admin_id (FK -> users)
quoted_price DECIMAL(10,2)
valid_until DATE
notes TEXT
status ENUM('Pending', 'Accepted', 'Rejected', 'Expired')
created_at TIMESTAMP
```

### `order_items` Table
```sql
item_id (PK)
order_id (FK -> orders)
product_id (FK -> products)
quantity INT
unit_price DECIMAL(10,2)
subtotal DECIMAL(10,2)
rfq_response_id (FK -> rfq_responses, nullable)
```

---

## Notes

1. **Login Required:** RFQ submission now requires customer registration/login
2. **Quote Validity:** Quotes expire after the "Valid Until" date
3. **Price Lock:** Accepted quotes lock in the quoted price at checkout
4. **Order Tracking:** Orders from RFQs are linked via `rfq_response_id`
5. **Admin Only:** Only users with `role='Admin'` can send quotes

---

## Support

For issues or questions about this implementation, refer to the plan file at:
`C:\Users\fefe3\.claude\plans\bright-baking-popcorn.md`
