📌 Local Certificate Image Generator
Instant Shareable Certificate Images for Moodle

🧩 What This Plugin Does

This plugin automatically converts Moodle Custom Certificate PDFs into JPEG images and provides a public share link, allowing learners to showcase their certificates instantly.

✔ Key Features

🖼 Image created automatically after a certificate is issued

🔗 Share button on the My Certificate page

🌍 Public share link — no login required

📱 Works with WhatsApp, Facebook, LinkedIn previews (OG metadata)

🧩 No modification to core mod_customcert plugin

⚡ Runs in the background through Moodle cron, so cron must be running

🛠 Uses Poppler (pdftoppm) for PDF → Image conversion

🔐 Secure: the share link uses the random certificate code. Anyone with the link can see the certificate

🛠 Requirements

Moodle 5.0+ (tested on 5.0 and 5.3)

Custom Certificate plugin installed (mod_customcert)

Poppler utilities installed
Check:

pdftoppm -v

📂 Installation

Upload the ZIP via:
Site administration → Plugins → Install plugins

Click Continue through validation

Purge caches

🚀 How It Works

Certificate is issued → a background task is queued

Cron creates the PDF with mod_customcert and turns it into an image using Poppler

The My Certificate page shows the image and a Share button

Learner gets a public page to showcase their achievement

Example share link:

https://yourmoodlesite.com/local/certimagegen/certificate.php?code=f4zji20Bho

🎯 Why Use This Plugin?

Give your learners a professional way to:

Share certificates on LinkedIn

Send proof on WhatsApp or email

Display achievements on resumes & portfolios

Just like Coursera, Udemy, LinkedIn Learning — inside Moodle 🎉

📝 Changes

1.1.0
- Security fixes. Please upgrade.
- Certificate images show the real code and issue date. Existing images are recreated after the upgrade.
- Works with Custom certificate for Moodle 5.2 and 5.3.
- New setting: link preview description.
