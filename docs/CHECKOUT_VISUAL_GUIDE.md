# Payment Checkout Page - Visual Guide

## Page Layout

```
┌─────────────────────────────────────────────────────────────────┐
│                    COMPLETE YOUR ORDER                          │
│     You're just a few steps away from launching your digital    │
│                         newspaper                               │
└─────────────────────────────────────────────────────────────────┘

┌─────────────────────────────────┬───────────────────────────────┐
│  📋 ACCOUNT INFORMATION         │  📊 ORDER SUMMARY            │
│                                 │                               │
│  Company Name: [____________]   │  Professional Plan            │
│  Subdomain: [____].aumverse.lo  │  💼 MONTHLY                  │
│  Admin Name: [_____________]    │                               │
│  Email: [__________________]    │  Subtotal:        $79.99     │
│  Password: [_______________]    │  14-Day Trial:     FREE      │
│  Confirm: [________________]    │  Setup Fee:       $0.00      │
│  Phone: [__________________]    │  ─────────────────────────   │
│                                 │  DUE TODAY:       $0.00      │
│  💳 PAYMENT METHOD             │                               │
│                                 │  ℹ️  First payment of $79.99 │
│  ┌────────┐ ┌────────┐ ┌──────┐│  will be charged on:         │
│  │ 💳     │ │ 💰     │ │ 📱   ││  October 20, 2025            │
│  │ STRIPE │ │ PAYPAL │ │ UPI  ││                               │
│  │ Active │ │        │ │      ││  ✅ WHAT'S INCLUDED:         │
│  └────────┘ └────────┘ └──────┘│  • 20GB Storage              │
│                                 │  • 200 Editions/month        │
│  Card Information               │  • 50 Categories             │
│  ┌─────────────────────────────┐│  • Advanced Analytics        │
│  │ 4242 4242 4242 4242        ││  • Priority Support          │
│  │ MM/YY  CVC                  ││  • Custom Branding           │
│  └─────────────────────────────┘│  • API Access                │
│                                 │                               │
│  Cardholder Name: [_________]   │  ⚠️  Cancel anytime during   │
│  ZIP Code: [____]               │  trial with no charges       │
│                                 │                               │
│  ┌───────────────────────────┐ │                               │
│  │ 🔒 Pay $79.99 Securely    │ │                               │
│  └───────────────────────────┘ │                               │
│                                 │                               │
│  🛡️  SECURE PAYMENT             │                               │
│  Your payment information is    │                               │
│  encrypted and secure           │                               │
└─────────────────────────────────┴───────────────────────────────┘
```

## Payment Gateway Selection

### When User Selects Different Gateways:

**Stripe Selected** (Default):
```
┌─────────────────────────────────────────────────┐
│ 💳 CREDIT CARD      ✓                          │
│ Visa, Mastercard, Amex                          │
└─────────────────────────────────────────────────┘

Shows:
- Card number input (Stripe Elements)
- Expiry and CVC fields
- Cardholder name
- ZIP code
- Submit button: "🔒 Pay $79.99 Securely"
```

**PayPal Selected**:
```
┌─────────────────────────────────────────────────┐
│ 💰 PAYPAL           ✓                          │
│ Fast & Secure                                   │
└─────────────────────────────────────────────────┘

Shows:
- Info message: "Click the PayPal button below..."
- PayPal Smart Button (yellow button)
- Redirects to PayPal for authentication
```

**Razorpay Selected**:
```
┌─────────────────────────────────────────────────┐
│ 📱 UPI / CARDS      ✓                          │
│ Razorpay (India)                                │
└─────────────────────────────────────────────────┘

Shows:
- Info message: "Pay using UPI, Cards, Net Banking..."
- Submit button: "📱 Pay ₹6,599 with Razorpay"
- Opens Razorpay modal on click
```

## User Interaction Flow

### Step 1: Fill Account Information
```
User enters:
✓ Company: "Tech Daily News"
✓ Subdomain: "tech-daily-news" (auto-generated)
✓ Admin: "John Smith"
✓ Email: "john@techdaily.com"
✓ Password: ********** (min 8 chars)
✓ Confirm: ********** (must match)
✓ Phone: "+1 555-0100" (optional)
```

### Step 2: Select Payment Gateway
```
Click on payment method card:
→ Card highlights with blue border
→ Checkmark appears in top-right
→ Corresponding payment form slides down
```

### Step 3: Enter Payment Details

**For Stripe**:
```
1. Card number field focuses automatically
2. User types: 4242 4242 4242 4242
3. Fields validate in real-time
4. Red border if invalid, green if valid
5. Enter cardholder name and ZIP
6. Click "Pay Securely" button
```

**For PayPal**:
```
1. Click PayPal button
2. Redirects to PayPal login
3. User logs in with PayPal account
4. Approves subscription
5. Returns to site with confirmation
```

**For Razorpay**:
```
1. Click "Pay with Razorpay" button
2. Razorpay modal opens
3. Select payment method (UPI/Card/Net Banking)
4. Complete payment
5. Modal closes on success
```

### Step 4: Processing
```
Button shows:
→ Spinner icon
→ "Processing..." text
→ Button disabled

Background:
→ Sends data to /api/payment/process.php
→ Creates tenant account
→ Sets up database
→ Stores payment method
```

### Step 5: Success
```
Alert appears:
┌─────────────────────────────────────────────┐
│ ✓ Payment successful!                       │
│   Setting up your account...                │
└─────────────────────────────────────────────┘

Then redirects to:
→ signup-success.php?tenant=tech-daily-news
```

### Step 6: Error Handling
```
If error occurs:
┌─────────────────────────────────────────────┐
│ ✗ Subdomain already exists.                 │
│   Please choose a different one.            │
└─────────────────────────────────────────────┘

Button resets:
→ Spinner stops
→ "Pay Securely" text returns
→ Button enabled
→ User can fix error and retry
```

## Validation Rules

### Client-Side (JavaScript)
```
✓ Company name: Required
✓ Subdomain: Required, lowercase, no spaces
✓ Admin name: Required
✓ Email: Required, valid format
✓ Password: Required, min 8 chars
✓ Confirm: Must match password
✓ Card: Validated by Stripe Elements
```

### Server-Side (PHP)
```
✓ All fields present
✓ Subdomain format: ^[a-z0-9-]+$
✓ Email format: filter_var(..., FILTER_VALIDATE_EMAIL)
✓ Password length >= 8
✓ Subdomain unique (database check)
✓ Email unique (database check)
✓ Plan exists in SUBSCRIPTION_PLANS
```

## Responsive Design

### Desktop (>992px)
```
┌────────────────────┬──────────────┐
│   Account Form     │   Summary    │
│   Payment Method   │   Sticky     │
│   2/3 width        │   1/3 width  │
└────────────────────┴──────────────┘
```

### Tablet (768-992px)
```
┌────────────────────┬──────────────┐
│   Account Form     │   Summary    │
│   Payment Method   │   Scrolls    │
│   60% width        │   40% width  │
└────────────────────┴──────────────┘
```

### Mobile (<768px)
```
┌─────────────────────────┐
│   Account Form          │
│                         │
│   Payment Method        │
│   (stacked vertically)  │
│                         │
│   Order Summary         │
│   (below form)          │
└─────────────────────────┘
```

## Color Scheme

```
Primary (Buttons, Active States):
🟦 #4f46e5 (Indigo)

Secondary (Success):
🟩 #10b981 (Green)

Danger (Errors):
🟥 #ef4444 (Red)

Dark (Text):
⬛ #1f2937 (Gray 800)

Light (Background):
⬜ #f9fafb (Gray 50)
```

## Animation Effects

### Payment Method Selection
```
Click → Pulse animation
Border expands and fades out
Duration: 0.6s
```

### Form Input Focus
```
Focus → Border changes to blue
Shadow appears
Slight upward movement (-1px)
Duration: 0.3s
```

### Alert Messages
```
Appear → Slide down from top
Fade in
Duration: 0.5s
```

### Loading State
```
Button → Spinner rotates
Text becomes transparent
Border spins continuously
Duration: 0.8s per rotation
```

## Error States

### Field Validation Errors
```
Empty field on submit:
┌─────────────────────┐
│ [________________] │ ← Red border
│ This field is required
└─────────────────────┘
```

### API Errors
```
Subdomain exists:
┌─────────────────────────────────────┐
│ ⚠️ Subdomain already exists.        │
│    Please choose a different one.   │
└─────────────────────────────────────┘
```

### Payment Gateway Errors
```
Card declined:
┌─────────────────────────────────────┐
│ ⚠️ Your card was declined.          │
│    Please try a different card.     │
└─────────────────────────────────────┘
```

## Success State

### Successful Payment
```
┌─────────────────────────────────────┐
│ ✓ Payment successful!               │
│   Setting up your account...        │
└─────────────────────────────────────┘

Progress:
[████████████████░░░░] 80%

Then redirects in 2 seconds
```

## Backend Response Flow

### Success Response
```json
{
  "success": true,
  "message": "Account created successfully!",
  "data": {
    "tenant_id": 15,
    "subdomain": "tech-daily-news",
    "trial_end": "2025-10-20 14:30:00",
    "login_url": "http://tech-daily-news.aumverse.local/admin/",
    "username": "tech-daily-news_admin"
  }
}
```

Frontend handles:
1. Shows success alert
2. Waits 2 seconds
3. Redirects to login_url

### Error Response
```json
{
  "success": false,
  "message": "Subdomain already exists. Please choose a different one.",
  "data": {}
}
```

Frontend handles:
1. Shows error alert
2. Scrolls to top
3. Re-enables submit button
4. User can fix and retry

---

## Quick Test Guide

### 1. Open Page
```
http://localhost/epaper-saas/checkout.php?plan=professional&billing=monthly
```

### 2. Fill Form
```
Company: Test Paper
Subdomain: test-paper (auto-fills)
Name: John Doe
Email: john@test.com
Password: Test1234!
Confirm: Test1234!
```

### 3. Test Stripe
```
Card: 4242 4242 4242 4242
Expiry: 12/25
CVC: 123
ZIP: 12345
Name: John Doe
```

### 4. Submit
```
Click "🔒 Pay $79.99 Securely"
```

### 5. Check Database
```sql
SELECT * FROM tenants WHERE subdomain = 'test-paper';
SELECT * FROM tenant_subscriptions WHERE tenant_id = {id};
```

### 6. Check Files
```
/tenants/test-paper/
/logs/payment_errors.log (if errors)
```

---

**Visual Guide Version**: 1.0
**Date**: October 6, 2025
**Status**: Complete
