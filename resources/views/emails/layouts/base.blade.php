<!DOCTYPE html>
<html lang="{{ $lang ?? 'en' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>@yield('title', 'Task Manager')</title>
</head>
<body style="margin: 0; padding: 0; width: 100%; background-color: #ffffff; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;">

<table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="max-width: 600px; margin: 0 auto;">

    <!-- Header -->
    <tr>
        <td style="padding: 40px 32px 32px; border-bottom: 1px solid #e5e7eb;">
            <h1 style="margin: 0; font-size: 20px; font-weight: 600; color: #111827;">
                {{ config('app.name', 'Task Manager') }}
            </h1>
        </td>
    </tr>

    <!-- Body -->
    <tr>
        <td style="padding: 32px;">

            <!-- Greeting -->
            <p style="margin: 0 0 24px; font-size: 16px; color: #111827;">
                @yield('greeting')
            </p>

            <!-- Intro -->
            <p style="margin: 0 0 24px; font-size: 15px; line-height: 24px; color: #4b5563;">
                @yield('intro')
            </p>

            <!-- Task Card -->
            @hasSection('task_details')
                <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="background-color: #f9fafb; border: 1px solid #e5e7eb; border-radius: 8px; margin-bottom: 24px;">
                    <tr>
                        <td style="padding: 24px;">
                            @yield('task_details')
                        </td>
                    </tr>
                </table>
            @endif

            <!-- Additional Message -->
            @hasSection('additional_message')
                <p style="margin: 0 0 24px; font-size: 14px; line-height: 22px; color: #6b7280;">
                    @yield('additional_message')
                </p>
            @endif

            <!-- CTA Button -->
            @hasSection('button_url')
                <table role="presentation" cellspacing="0" cellpadding="0" border="0">
                    <tr>
                        <td>
                            <a href="@yield('button_url')" target="_blank" style="display: inline-block; padding: 12px 24px; background-color: #111827; color: #ffffff; font-size: 14px; font-weight: 500; text-decoration: none; border-radius: 6px;">
                                @yield('button_text', 'View Task')
                            </a>
                        </td>
                    </tr>
                </table>
            @endif

        </td>
    </tr>

    <!-- Footer -->
    <tr>
        <td style="padding: 24px 32px; border-top: 1px solid #e5e7eb;">
            <p style="margin: 0; font-size: 13px; color: #9ca3af;">
                © {{ date('Y') }} {{ config('app.name', 'Task Manager') }}
            </p>
        </td>
    </tr>

</table>

</body>
</html>
