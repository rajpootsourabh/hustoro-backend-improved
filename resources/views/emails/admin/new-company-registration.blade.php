@component('mail::message')
# 🚀 New Company Registration

A new company has registered on {{ $appName }} and requires review.

## Company Details:
- **Company Name:** {{ $company->name }}
- **Website:** [{{ $company->website }}]({{ $company->website }})
- **Status:** Pending Approval
- **Registration Date:** {{ $registrationDate }}
- **Registration IP:** {{ $ipAddress }}
- **Location:** {{ $location }}

## Primary Contact (Company Owner):
- **Name:** {{ $user->first_name }} {{ $user->last_name }}
- **Email:** {{ $user->email }}
- **Phone:** {{ $company->phone_number ?? 'Not provided' }}

## Company Information:
- **Company Size:** {{ $company->size ?? 'Not specified' }}
- **Description:** {{ $company->company_description ?? 'No description provided' }}
- **Evaluating Website:** {{ $company->evaluating_website }}

## Registration Details:
- **Device:** {{ $deviceInfo['device'] }}
- **Browser:** {{ $deviceInfo['browser'] }}
- **Operating System:** {{ $deviceInfo['os'] }}

@component('mail::panel')
## ⚡ Quick Actions Required:
1. **Review company details** for completeness
2. **Verify company information** if necessary
3. **Approve or reject** the registration
4. **Contact the company** if more information is needed
@endcomponent

@component('mail::button', ['url' => $adminPanelUrl, 'color' => 'primary'])
👨‍💼 Review in Admin Panel
@endcomponent

@component('mail::subcopy')
**Note:** This is an automated notification. The company account will remain in "pending" status until manually reviewed and approved by an administrator.
@endcomponent

Regards,<br>
{{ $appName }} System

@component('mail::footer')
© {{ $currentYear }} {{ $appName }}. All rights reserved.<br>
This notification was sent to administrators only.
@endcomponent
@endcomponent