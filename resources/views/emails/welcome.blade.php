@component('mail::message')
# 🎉 Welcome to {{ $appName }}, {{ $user->first_name }}!

We're thrilled to have you and **{{ $company->name }}** on board! Your account has been successfully created and is now ready to use.

## Your Account Details:
- **Company:** {{ $company->name }}
- **Email:** {{ $user->email }}
- **Account Type:** Company Owner
- **Registration Date:** {{ now()->format('F j, Y') }}

@component('mail::panel')
## 📋 Next Steps:
1. **Verify your email** (if required by your company policy)
2. **Complete your company profile** to get the most out of our platform
3. **Explore the dashboard** to discover all features
4. **Invite team members** to collaborate
@endcomponent

@component('mail::button', ['url' => $dashboardUrl, 'color' => 'success'])
🚀 Go to Dashboard
@endcomponent

@component('mail::button', ['url' => $loginUrl, 'color' => 'primary'])
🔐 Login to Your Account
@endcomponent

## 🛡️ Account Security Tips:
- Keep your password secure and don't share it with anyone
- Enable two-factor authentication for added security
- Regularly update your password
- Contact support immediately if you notice any suspicious activity

## 📞 Need Help?
- **Support Email:** [{{ $supportEmail }}](mailto:{{ $supportEmail }})
- **Admin Contact:** [{{ $adminEmail }}](mailto:{{ $adminEmail }})
- **Documentation:** [{{ config('app.url') }}/docs]({{ config('app.url') }}/docs)

@component('mail::panel')
## ⚠️ Important Notice
Your company account is currently in **"pending"** status and will be reviewed by our team. You'll receive another email once your account is approved and fully activated.
@endcomponent

We're excited to see what you'll achieve with {{ $appName }}!

Best regards,<br>
The {{ $appName }} Team

@component('mail::subcopy')
If you didn't create this account, please contact our support team immediately at [{{ $supportEmail }}](mailto:{{ $supportEmail }}).
@endcomponent

@component('mail::footer')
© {{ $currentYear }} {{ $appName }}. All rights reserved.<br>
[Privacy Policy]({{ config('app.url') }}/privacy) | [Terms of Service]({{ config('app.url') }}/terms)<br>
This is an automated message, please do not reply to this email.
@endcomponent
@endcomponent