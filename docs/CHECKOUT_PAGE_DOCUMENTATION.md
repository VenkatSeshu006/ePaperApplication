# Payment Checkout Page - Implementation Documentation

## Overview
The payment checkout page (`checkout.php`) provides a complete payment collection and tenant creation flow with support for three payment gateways: Stripe, PayPal, and Razorpay.

## Files Created

### 1. **checkout.php** (Main Page)
- **Location**: `/checkout.php`
- **Purpose**: Payment form and tenant registration
- **Features**:
  - Account information collection (company, subdomain, admin details)
  - Multi-gateway payment selection (Stripe/PayPal/Razorpay)
  - Stripe Elements integration for credit card processing
  - PayPal Smart Buttons for PayPal subscriptions
  - Razorpay Checkout for UPI and Indian payments
  - Order summary with plan details
  - 14-day free trial display
  - Responsive design with Bootstrap 5

### 2. **api/payment/process.php** (Backend)
- **Location**: `/api/payment/process.php`
- **Purpose**: Process payments and create tenants
- **Functionality**:
  - Input validation and sanitization
  - Subdomain uniqueness check
  - Email uniqueness check
  - Tenant record creation
  - Subscription record creation
  - Payment method storage for trial billing
  - Tenant database creation and initialization
  - Admin user creation
  - Directory structure setup
  - Welcome email sending
  - Transaction rollback on errors
  - Error logging

### 3. **assets/css/checkout.css** (Styling)
- **Location**: `/assets/css/checkout.css`
- **Purpose**: Enhanced checkout page styling
- **Features**:
  - Animation effects for payment method selection
  - Form input focus effects
  - Loading spinner animations
  - Alert slide-down animations
  - Mobile responsive styles
  - Print-friendly styles
  - Accessibility improvements

## Flow Diagram

```
User Flow:
1. User visits pricing.php
2. Selects a plan (Basic/Professional/Enterprise)
3. Clicks "Get Started" → Redirects to checkout.php?plan=basic&billing=monthly
4. Fills account information form
5. Selects payment gateway (Stripe/PayPal/Razorpay)
6. Enters payment details
7. Submits payment
8. Backend processes:
   - Creates tenant record
   - Creates subscription (trial status)
   - Stores payment method
   - Creates tenant database
   - Creates admin user
   - Sets up directory structure
   - Sends welcome email
9. Redirects to signup-success.php with login credentials
```

## Payment Gateway Integration

### Stripe Integration
```javascript
// Client-side: Stripe Elements
const stripe = Stripe('pk_test_...');
const cardElement = stripe.elements().create('card');

// On submit:
1. Create payment method with Stripe.js
2. Send payment method ID to backend
3. Backend stores for future billing
4. Trial starts immediately
```

**Trial Behavior**: Payment method collected, no charge until trial ends.

### PayPal Integration
```javascript
// Client-side: PayPal Smart Buttons
paypal.Buttons({
  createSubscription: function(data, actions) {
    return actions.subscription.create({
      'plan_id': 'P-XXX...'
    });
  },
  onApprove: function(data, actions) {
    // Send subscription ID to backend
  }
}).render('#paypal-button-container');
```

**Trial Behavior**: Subscription created with trial period, no charge until trial ends.

### Razorpay Integration
```javascript
// Client-side: Razorpay Checkout
const options = {
  key: 'rzp_test_...',
  amount: priceInPaise,
  currency: 'INR',
  handler: function(response) {
    // Send payment ID and signature to backend
  }
};
const rzp = new Razorpay(options);
rzp.open();
```

**Trial Behavior**: Payment method verified, subscription created with trial period.

## Database Operations

### Tables Modified

#### 1. **tenants**
```sql
INSERT INTO tenants (
    company_name, subdomain, admin_name, admin_email,
    admin_password, phone, status, created_at
) VALUES (?, ?, ?, ?, ?, ?, 'trial', NOW())
```

#### 2. **tenant_subscriptions**
```sql
INSERT INTO tenant_subscriptions (
    tenant_id, plan_name, billing_cycle, status,
    current_period_start, current_period_end,
    trial_start, trial_end, gateway_subscription_id,
    gateway_customer_id, payment_gateway, created_at
) VALUES (?, ?, ?, 'trialing', NOW(), ?, NOW(), ?, ?, ?, ?, NOW())
```

#### 3. **payment_methods**
```sql
INSERT INTO payment_methods (
    tenant_id, payment_gateway, gateway_payment_method_id,
    is_default, created_at
) VALUES (?, ?, ?, 1, NOW())
```

### Tenant Database Creation
```sql
CREATE DATABASE epaper_tenant_{id}
```

Then executes schema from `ePaper/ePaper.sql`:
- admin table (admin user)
- settings table (site configuration)
- categories, editions, clips, etc.

## URL Parameters

### checkout.php
- `plan`: Plan name (basic, professional, enterprise)
- `billing`: Billing cycle (monthly, yearly)

**Example**: `checkout.php?plan=professional&billing=yearly`

## API Endpoints

### POST /api/payment/process.php

**Request Body** (JSON):
```json
{
  "company_name": "My News Paper",
  "subdomain": "my-news-paper",
  "admin_name": "John Doe",
  "admin_email": "john@example.com",
  "admin_password": "SecurePass123!",
  "phone": "+1234567890",
  "plan": "professional",
  "billing": "monthly",
  "payment_method": "stripe",
  "payment_method_id": "pm_1234567890" // Optional, for Stripe
}
```

**Success Response**:
```json
{
  "success": true,
  "message": "Account created successfully!",
  "data": {
    "tenant_id": 15,
    "subdomain": "my-news-paper",
    "trial_end": "2025-10-20 14:30:00",
    "login_url": "http://my-news-paper.aumverse.local/admin/",
    "username": "my-news-paper_admin"
  }
}
```

**Error Response**:
```json
{
  "success": false,
  "message": "Subdomain already exists. Please choose a different one.",
  "data": {}
}
```

## Security Features

### Input Validation
- ✅ Subdomain format: `^[a-z0-9-]+$`
- ✅ Email format validation
- ✅ Password minimum 8 characters
- ✅ XSS protection with htmlspecialchars (where needed)
- ✅ SQL injection prevention with prepared statements

### Payment Security
- ✅ PCI-compliant: No card data stored on server
- ✅ Stripe Elements: Tokenizes card data
- ✅ PayPal: Redirect-based, no data exposure
- ✅ Razorpay: Signature verification

### Error Handling
- ✅ Transaction rollback on failure
- ✅ Error logging to `/logs/payment_errors.log`
- ✅ User-friendly error messages
- ✅ No sensitive data in client responses

## Testing

### Test with Stripe
```
Card Number: 4242 4242 4242 4242
Expiry: Any future date
CVC: Any 3 digits
ZIP: Any 5 digits
```

### Test with PayPal
Use PayPal Sandbox account:
- Email: sb-buyer@business.example.com
- Password: Test1234

### Test with Razorpay
```
Card Number: 5267 3181 8797 5449
Expiry: Any future date
CVV: Any 3 digits
OTP: 1234
```

## Configuration Required

### 1. Update platform_config.php
```php
// Stripe
define('STRIPE_PUBLISHABLE_KEY', 'pk_live_...');
define('STRIPE_SECRET_KEY', 'sk_live_...');

// PayPal
define('PAYPAL_CLIENT_ID', 'YOUR_CLIENT_ID');
define('PAYPAL_CLIENT_SECRET', 'YOUR_CLIENT_SECRET');

// Razorpay
define('RAZORPAY_KEY_ID', 'rzp_live_...');
define('RAZORPAY_KEY_SECRET', 'YOUR_SECRET_KEY');
```

### 2. Enable Payment Gateways in Database
```sql
UPDATE payment_gateways 
SET is_active = 1 
WHERE gateway_name IN ('stripe', 'paypal', 'razorpay');
```

### 3. Configure Mail Server (Optional)
For welcome emails to work, configure PHP mail() or use SMTP.

## File Structure

```
epaper-saas/
├── checkout.php              # Main checkout page
├── pricing.php               # Pricing selection page
├── signup-success.php        # Success redirect page
├── api/
│   └── payment/
│       └── process.php       # Payment processing backend
├── assets/
│   └── css/
│       └── checkout.css      # Checkout styling
├── shared/
│   ├── config/
│   │   └── platform_config.php  # Payment gateway config
│   └── classes/
│       ├── DatabaseManager.php
│       ├── StripePaymentGateway.php
│       ├── PayPalPaymentGateway.php
│       └── RazorpayPaymentGateway.php
└── logs/
    └── payment_errors.log    # Error logging
```

## Next Steps

### 1. **Test the Flow**
```bash
# Start XAMPP
# Visit: http://localhost/epaper-saas/pricing.php
# Select a plan and test signup
```

### 2. **Configure Production Keys**
Replace test API keys with production keys in `platform_config.php`

### 3. **Setup Webhooks**
Configure webhook endpoints for each gateway:
- Stripe: `/api/webhooks/stripe.php`
- PayPal: `/api/webhooks/paypal.php`
- Razorpay: `/api/webhooks/razorpay.php`

### 4. **Test Trial Expiration**
Set up cron job for `/cron/renewal_cron.php` to handle:
- Trial expiration
- Automatic billing
- Failed payment handling

### 5. **Email Configuration**
Setup SMTP for reliable welcome email delivery

## Troubleshooting

### Issue: "Subdomain already exists"
**Solution**: Choose a different subdomain or delete existing tenant from database

### Issue: Payment gateway not showing
**Solution**: Check `payment_gateways` table, ensure `is_active = 1`

### Issue: Database connection error
**Solution**: Verify database credentials in `platform_config.php`

### Issue: Stripe Elements not loading
**Solution**: Check browser console, ensure Stripe publishable key is valid

### Issue: PayPal buttons not rendering
**Solution**: Verify PayPal Client ID in `platform_config.php`

### Issue: Welcome email not sent
**Solution**: Configure PHP mail() or SMTP, check spam folder

## Support

For issues or questions:
1. Check `/logs/payment_errors.log` for detailed error messages
2. Verify database tables and schema
3. Test with payment gateway test credentials first
4. Review browser console for JavaScript errors

---

**Created**: October 6, 2025
**Version**: 1.0
**Status**: Ready for testing
