
# Table of Contents

1.  [WP and Next Takehome Assessment](#orgd078826)
    1.  [Prerequisites](#orgf8bd17d)
    2.  [Form Details](#org2ecd57c)
    3.  [Takehome-WP](#orgafa13f6)
        1.  [WordPress Environment](#org5839668)
        2.  [Plugin Details and Instructions](#org9b51a70)
    4.  [Takehome-Next](#org05b9c3c)
        1.  [Next.js Setup](#orgd0abb47)
    5.  [Lighthouse Reports](#orgac8d801)
        1.  [WordPress](#org644ba31)
        2.  [Next.js](#org357c514)


<a id="orgd078826"></a>

# WP and Next Takehome Assessment

This repo includes both the WordPress and Next.js sections of the 2026 Takehome Assessment. This readme covers the two folders included, how to setup each instance, and how they interact with each other. Code comments are included in files.


<a id="orgf8bd17d"></a>

## Prerequisites

To run this project in its entirety, you'll need:

-   A local WordPress environment
-   Node/NPM


<a id="org2ecd57c"></a>

## Form Details

Across both instances, the form requires first name, last name, and email fields filled out, as well as an acknowledgment of the terms of service. The email field requires an `@` between the address and requires a `.something`, eg `name@email.com`. If a phone number is included, it must be 10 digits long. If a date of birth is included, it cannot be after the current day the form is being filled out. There are error messages included to help guide the user.


<a id="orgafa13f6"></a>

## Takehome-WP

In this section I'm going to outline the setup instructions for WordPress and also go through what the plugin does and how it interacts with WordPress and external forms.

Before setting everything up, please run the `rename-table.sh` script to rename the WordPress DB table we're going to create with our plugin. The table is currently named `user_submissions` to omit the company's name this takehome is associated with, but this can easily be changed with this script. The script will prompt you with the old table name and the new table name. Once you've inputted both, the table name will be updated. This script specifically changes the `custom_lead_form.php` file and you can verify the updates there.


<a id="org5839668"></a>

### WordPress Environment

I used [VVV](https://github.com/Varying-Vagrant-Vagrants/vvv) for my local WordPress setup during this project. It's a simple multisite VM setup that does a lot of the heavy lifting, but any local WordPress environment should work.


<a id="org9b51a70"></a>

### Plugin Details and Instructions

The `takehome-wp` folder in this repo includes the plugin, necessary script files, and styles. It can be placed directly in the `wp-content/plugins` folder in your working WordPress directory.

`custom_lead_form.php` includes all of the core functionality for this plugin, including the shortcode for the form itself. `assets/lead_capture.js` handles form validation and error messages.

Once you enable the plugin, a few things happen:

1.  The plugin will create a custom submission table in your database.
2.  The plugin will create a custom admin dashboard page titled Lead Captures where you can view the submissions from your form.
3.  The plugin will create an API that can be used for submissions and handle CORS, specifically from the Next.js form included in this repo. It can be accessed via `http://yourwordpress.website/wp-json/clc/v1/submit`.

Once the plugin is active, be sure to navigate to Settings > Permalinks in your admin dashboard and change Permalink Structure to anything other than the Plain setting. Otherwise the API won't work properly.

The plugin can be placed on any page with the shortcode `[custom_lead_form]`. For my testing, I worked on a blank page and only included the shortcode.


<a id="org05b9c3c"></a>

## Takehome-Next

In this section I'm going to outline the setup instructions for the Next.js form. It's a copy of the WordPress form, has the same functionality, but plugs into the WordPress API we created with our plugin.


<a id="orgd0abb47"></a>

### Next.js Setup

The `takehome-next` folder includes a full Next.js application that houses the port of our WordPress form. The form file can be found at `app/components/leadform.tsx`. Run `npm install` and then `npm run dev` to boot the application. You can preview and interact with the form at `localhost:3000`.

The `.env` file in this repo includes our API vairable and currently points to `one.wordpress.test` as the domain because that's the default local WordPress site included with [VVV.](https://github.com/Varying-Vagrant-Vagrants/vvv) If you are hosting your WordPress site at a different URL, you'll need to update the `NEXT_PUBLIC_WP_API_URL` in your `.env` file to reflect your domain. Otherwise, the form submission will not work.

The form should look and act identically to the WordPress plugin form we installed in the previous section. Once a form is submitted, it will show up in our WordPress database and can be previewed via phpMyAdmin or our Lead Captures admin page.


<a id="orgac8d801"></a>

## Lighthouse Reports


<a id="org644ba31"></a>

### WordPress

![img](./wp-lighthouse.png)


<a id="org357c514"></a>

### Next.js

![img](./next-lighthouse.png)

