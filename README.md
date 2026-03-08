Description / Purpose
A website where users book their interior design appointment. After the last step submission an appointment is created in both the user's email calendar and the selected store email calendar.


public_html/index.php

The booking process consists of 4 steps. (Or 3 if Virtual was selected on step 1)

private/include/client: The custom logic is organised in private/include/client/classes via psr-4 namespaces as specified in private/include/client/composer.json. The autoload of the classes that are used is included at the top of the file, so is config.local.inc used for storing const with sensitive information not to be pushed to git.

private/include/3rd_party_libs: Any 3rd party libraries are stored here and loaded in the corresponding custom logic class. Each library has its own composer.json that sets what version of the library (and other settings/dependencies) to be installed in order to accommodate with server specifics (such as php version).

private/ther_db_compatibility_check.php: DB compatibility management is handled here. You write new DB changes here under new client code version then the file must be run from the terminal on each deployment it is pushed to so all client code versions (that are not run) are run for the deployment.

pipelines/build.yml: the pipeline config that is run every time a git push was made. Here it is specified each composer.json to be run on the deployment whose git branch was updated (i.e. uat branch for uat deployment, main branch for live, etc.). All pipelines configs to be run are included in .gitlab-ci.yml



public_html/index.php structure:

Handling user submissions are at the top, followed by the backend usage of ajax calls. Followed by the JS frontend functionality for each step, followed by the css for each step, followed by the html organised with the bootstrap points system.

The information submitted from each step is stored in cookies all the way to the last step where it is stored/send accordingly. All cookies are cleared if the user starts again from the home page or if they close their browser. They cannot go back to previous step, pressing the browser back button will result in "Session expired" action forcing them to start again.

Step 1: Users select the service type they want.

Step 2: Users select a store by searching using their address/postcode. This step is skipped if they selected Virtual on step 1. The user enters an address/postcode and the page provides a list of stores from the `trans_db`.`store` table. The stores are ordered by distance from the provided address/postcode. "Map View" is available.

Step 3: They select a date/time for the appointment from a calendar. Availbale dates/times are pulled from the outlook calendar of the selected store (Or from myemail@example.com if Virtual was selected on step 1)

Step 4: Users fill in their personal details plus some extra information for their kitchen needs. After passing validation the booking is created with the information provided in the outlook calendar (using the MS graph library) of the selected store email (the store email and address are pulled from `trans_db`.`store`) Or created for myemail@example.com if Virtual was selected on step 1. The booking information is then stored in `kitchen_db`.`ther_kitchen_appointment_requests`. 2 emails are sent (using the attentive service) with the booking information:

To the store email (Or myemail@example.com if Virtual was selected).
To the user email.
At the end an extra api call would be made to attentive if marketing opt-in was ticked.

Step 5: On screen confirmation of the booking.



/send-plan/ page:
Users submit a form where they provide their details in the fields seen on the screenshot below. They must attach upto 4 files and/or provide urls for their plans. At the end of the form they select If they want to opt-in for marketing.

The submitted information (after it passes validation) is stored in table `kitchen_db`.`customer_plan`. If there are attached files they are stored in AWS S3 service bucket and links for their download are provided in the emails sent to myemail@example.com and the user.

At the end of the submission 2 emails are sent (to myemail@example.com and the user, using the Attentive service) with all the details submitted. If the user ticked the checkbox to opt-in for marketing an extra api call would be made to Attentive for this purpose.

PHP file structure:
At the top: the form submission code, followed by the page javascript, inline css, the html (designed with bootstrap).