# CHAPTER ONE: INTRODUCTION

## 1.1 Background of the implementation
The evolution of web-based technologies has not only led to radical development in the way businesses manage and access services, but these revolutionary platforms have also reshaped the daily operations of enterprises in various ways. This technological development has had a major impact on the most important area of business operations, which is the management of essential services such as automotive repair and maintenance.

Customers today need more efficient, accessible, and on-demand tools to be able to manage their diverse service needs, from regular vehicle maintenance and diagnostics to complex engine repairs, than customers a few decades ago. It is crucial to focus on the unique needs and preferences of each customer, because every customer has different requirements, schedules, and expectations regarding their vehicle's upkeep. Web-based garage management systems assist service providers in engaging customers, understanding their pain points, and creating tailored, seamless, and efficient service experiences. It is also important for garages to apply innovative tools and features through which customers can be engaged in an attractive, interactive, and streamlined experience. By moving away from scattered paper records to a centralized digital hub, garages can significantly increase customer satisfaction, loyalty, and repeat business.

This document contains the comprehensive implementation and testing strategies of the Web-Based Garage Management System project for Rohobot Garage. It also encapsulates the algorithms, processes, and backend infrastructure on which the web-based service management system runs while users interact with it. We describe the maintenance strategy, including proactive monitoring, regular updates, and responsive troubleshooting, as well as the secure coding procedure and multi-layered security features of the application.

The implementation of our web-based Garage Management System is done using a combination of modern web technologies, such as responsive front-end frameworks (TailwindCSS, Alpine.js, HTML5), scalable backend architectures utilizing the Laravel 12 PHP framework (including Laravel Breeze for authentication), and a robust, secure MySQL database solution. We also utilize packages like Maatwebsite Excel for comprehensive data reporting. We have developed a comprehensive, user-friendly service management platform that seamlessly connects customers with receptionists, mechanics, and inventory managers. The hardware and infrastructure required for the implementation of our system include high-performance web servers, distributed database clusters, and reliable, high-bandwidth internet connectivity to ensure a smooth and reliable service experience for all users interacting with the platform.

## 1.2 Methods of Implementation
The system implementation for the Web-Based Garage Management System follows a **Phased Approach Strategy**. Rather than abruptly replacing the existing manual, paper-based operations of Rohobot Garage all at once, the system is introduced in targeted stages. 

First, the core inventory and customer registration modules will be deployed and utilized by the receptionists and inventory managers. Next, the mechanic job assignment and status tracking functionalities will be rolled out to the garage floor so mechanics can become accustomed to the new workflow. Finally, the customer-facing online dashboards and payment gateways will be opened to the public. This phased strategy minimizes operational disruption, allows staff to gradually adapt to the new digital workflows, and ensures that any initial bugs or user training gaps are resolved early in the transition phase.

---

# CHAPTER TWO: NAMING, CODING STANDARDS AND CODING PROCESS

## 2.1 Algorithms
Algorithm design is a crucial component in the development and optimization of the Garage Management System. This process involves creating a set of instructions and rules that enable the system to effectively manage and coordinate the various garage operations, timely task completion, and seamless integration with the needs of both customers and service mechanics. By developing a well-structured sequence of steps to address sub-problems, the system can effectively orchestrate the coordination of service requests, assignment of mechanics, and inventory deduction.

### 2.1.1 Pseudo Code for Login Case of System Users
```text
Start
Variables 
Email: ******** 
Password: ********* 
Then fill the login form 
Click on Login button
If (form is filled) 
  The system will checks its validity….
  If(Valid) 
    Generate database authentication process, 
    then connect to MySQL database and pass the queries
    $user = Auth::attempt(['email' => $email, 'password' => $password]);
    if ($user) {
      Create session 
      if (role == 'Admin') Redirect to Admin Dashboard
      else if (role == 'Mechanic') Redirect to Mechanic Dashboard
      else Redirect to Customer Dashboard
    } else {
      Display '<div class="alert alert-warning">Enter Valid Email and Password</div>'
    }
If (any queries fails) 
  Display error message to the user
Else 
  Ask the user to refill the form
End
```

### 2.1.2 Pseudo Code for Customer Registration
```text
Start
Variables 
Full Name: ********
Email: *********
Phone: *********
Password: *********
Confirm Password: *********
Then fill the form
Click on Signup button 
If (form is not filled) 
  Then system will ask please fill the required format 
Else 
  If (Valid) 
    It creates a database authentication and pass the queries 
    Then before inserting the user it makes validation and verifications 
    Check if phone number already exists in the database
    if (Customer::where('phone', $phone)->exists()) {
      Display "Phone number is already registered."
    }
    Else 
      Insert new customer record into database
      Display "You have successfully registered."
End
```

### 2.1.3 Pseudo Code for Inventory Deduction
```text
Start
Variables
Part ID: ********
Requested Quantity: ********
When Mechanic requests part and Inventory Manager approves:
Check current stock in Inventory Table:
If (current_stock >= requested_quantity)
  Deduct requested_quantity from current_stock
  Update Inventory Table
  Log transaction in Inventory_Transactions Table
  If (current_stock < min_threshold)
    Trigger Low-Stock Alert Notification
  End If
  Return Success Response
Else
  Return "Insufficient Stock" Error Message
End
```

## 2.2 Coding Standards

### 2.2.1 Naming Conventions
*   **Folder Naming:** The folder structure of our Web-Based Garage Management System follows a logical and descriptive naming convention based on the Laravel framework. All custom folder names are written in lowercase letters separated by hyphens (e.g., `service-requests`), and are designed to clearly represent the functionality or purpose of the files contained within.
*   **File Naming:** PHP Controller and Model files use PascalCase (e.g., `InvoiceController.php`, `ServiceRequest.php`). Blade template files use lowercase letters separated by hyphens and dots (e.g., `customer-profile.blade.php`). CSS stylesheets follow a descriptive naming convention that reflects their purpose (e.g., `mechanic-dashboard.css`). Resource files (such as images, icons, etc.) also follow a descriptive naming convention (e.g., `engine-repair.jpg`).
*   **Variable Naming:** We have followed a combination of camelCase and snake_case conventions for variable naming in our system. camelCase is used for most application variables (e.g., `$serviceRequestStatus`, `$customerContactInfo`). snake_case, where words are separated by underscores, is used for variables that represent user input, form requests, or database columns (e.g., `vehicle_plate`, `customer_id`).
*   **Database Structure:** Our system utilizes a MySQL database solution to store and manage the system's data. All tables use snake_case for naming (e.g., `repair_orders`, `spare_parts`).
*   **Arrays:** We follow the camelCase convention for naming array variables (e.g., `$customerDetails`, `$serviceRequestsList`).
*   **Strings:** For variables that contain dynamic content or require string interpolation, we use double quotes (`"`). For static, hardcoded strings that do not require any variable substitution, we use single quotes (`'`).

### 2.2.2 General Coding Standard
Since we used HTML, CSS, and JavaScript for the front end and the Laravel PHP language for backend development, we use strict coding standards (such as PSR-12) to develop the system. Coding conventions serve the following purposes:
✓ They create a consistent look to the code, so that readers can focus on content, not layout. 
✓ They enable readers to understand the code more quickly by making assumptions based on previous experience.
✓ They facilitate copying, changing, and maintaining the code.
✓ They improve code quality; this reduces the likelihood of bugs, improves code maintainability, and makes it easier to refactor or extend the codebase in the future.
✓ They facilitate collaboration and code sharing within the development team.

*   **Comment:** We use comments (`//` or `/* */`) at the beginning of a statement. Adding a comment is important for user readability of a program.
*   **Layout and Indentation:** We added an indentation style of 4 spaces per indentation level in our program to improve overall readability and visually separate different parts of the code.
*   **If Else Statement:** We recommend always using curly braces `{}` even for simple if statements to ensure consistent and maintainable code.

## 2.3 Coding Process
The coding process for our web-based system involves several steps:
1.  **Planning:** Defining the requirements for the system, identifying the features (like job tracking, inventory, billing), and developing a plan for how the application will be built.
2.  **Designing:** Creating a prototype of the user interface (UI), developing a consistent design, and ensuring the database architecture is scalable.
3.  **Coding:** Writing the code primarily using PHP (Laravel), MySQL, and JavaScript. We follow the PSR-12 coding standards to ensure code is well-organized.
4.  **Testing:** Thoroughly testing the system to ensure it is functional, free of bugs, and meets requirements. This involves unit testing, integration testing, and functional testing.
5.  **Deployment:** Deploying the system to a production environment where it can be accessed by the garage staff and customers securely.
6.  **Maintenance:** Providing ongoing maintenance and updates to ensure the system remains functional, secure, and up-to-date.

---

# CHAPTER THREE: TESTING PROCESS

## 3.1 Test Plan
The Garage Management System is a critical platform that requires thorough testing to ensure seamless functionality. The testing plan outlines a detailed strategy encompassing various types of tests, including unit testing, integration testing, system testing, and user acceptance testing. This multi-layered approach ensures that the system is thoroughly validated at both the component and the enterprise level.

## 3.2 Test Case Design
The comprehensive system testing strategy involves detailed test cases to thoroughly validate functionality.

| Input | Expected Result | Actual Outcome | Success/Fail |
| :--- | :--- | :--- | :--- |
| All inputs have valid value | The staff can login successfully | The user can login successfully | Success |
| Input field email empty | The system display an error message "cannot be empty" | The system display an error message "field cannot be empty" | Success |
| Input field password empty | The system display an error message "password field cannot be empty" | The system display an error message "password field cannot be empty" | Success |
| Invalid email or password | The system display an error message "Invalid user name or password" | The system display an error message "Invalid user name or password" | Success |
| Mechanic requests 5 oil filters | Inventory manager issues parts, stock reduces by 5 | Inventory manager issues parts, stock reduces by 5 | Success |
| Request 10 parts (only 2 in stock) | System blocks transaction, displays "Insufficient Stock" | System blocks transaction, displays "Insufficient Stock" | Success |

## 3.3 Test Procedures

### 3.3.1 Unit Testing
Unit testing is a vital component of the overall testing strategy. This process involves the systematic testing of individual units or components of the application's code. In our system, unit testing is essential for validating core functionalities, such as the code responsible for calculating invoice totals, hashing passwords, and deducting inventory quantities. 
**Login Test Data for Unit Testing:**
➢ Valid email and password.
➢ Invalid email and password.
➢ Empty email and password.
➢ Non-alphanumeric characters in email and password.

### 3.3.2 Integration Testing
Integration testing plays a vital role in validating the interactions and compatibility between the various subsystems and modules of the system. By simulating realistic usage scenarios, this phase uncovers any errors related to interfaces. For example, processing a service request involves the Service module interacting with the Job Assignment module, which later interacts with the Inventory and Billing modules. Integration testing ensures data flows seamlessly between these components.

### 3.3.3 System Testing
As the final phase of the comprehensive testing strategy, system testing plays a crucial role in validating the application's performance, security, and usability in its intended operational environment. This rigorous process involves evaluating the system as a whole, including its interactions with external APIs (like the Chapa Payment Gateway and email services).

---

# CHAPTER FOUR: SECURITY DESIGN & IMPLEMENTATION

## 4.1 Database Level Security
Database security is crucial for the web-based application to protect the data stored in the database from unauthorized access, modification, or deletion. 

*   **Authentication and Authorization:** Implementing a robust authentication and authorization system is essential to ensure that only authorized users have access to the database. The system supports different user roles (Administrators, Receptionists, Chief Mechanics, Mechanics, Inventory Managers, Customers) with specific permissions.
*   **Encryption:** The system uses encryption to protect sensitive data. User passwords are encrypted both at rest (in the database using Bcrypt hashing) and in transit (via HTTPS) to ensure they are protected from cyberattacks.

## 4.2 System Level Security
On our system, we have set security options that prevent the system from being accessed by unauthorized personnel. We have set user privileges that will redirect them to their respective pages by recognizing their user type as soon as they login.

*   **Access Control:** The system employs a comprehensive access control mechanism. Admins have overarching control, Receptionists manage customers and billing, Chief Mechanics and Mechanics handle vehicle assignments and status updates, and Inventory Managers handle parts issuing. Customers are restricted to viewing their own profiles, services, and billing.
*   **Confidentiality:** To protect confidentiality, the system employs strong authentication protocols. All data transmissions within the system are encrypted via SSL/TLS to prevent eavesdropping.
*   **Integrity:** The system has implemented measures to ensure the integrity of the data, maintaining its consistency through the use of relational database constraints, transaction rollbacks on failures, and pessimistic row-level locking for concurrent inventory updates.
*   **Availability:** To maintain availability, the system is designed with fault-tolerant cloud components. It leverages automated load balancing and redundancies provided by the hosting platform to prevent DoS attacks.
*   **Access Logging and Monitoring:** The system has comprehensive logging mechanisms to track all critical user activities, such as data modifications (e.g., inventory adjustments, payment confirmations) to detect suspicious behavior.

---

# CHAPTER FIVE: SYSTEM DEPLOYMENT STRATEGY

## 5.1 Deployment strategies
The deployment of the Web-Based Garage Management System follows a scalable cloud-hosting deployment strategy. The application backend and database are hosted on a secure Virtual Private Server (VPS) or cloud hosting provider specifically optimized for Laravel applications. The deployment process utilizes Continuous Integration/Continuous Deployment (CI/CD) pipelines connected to the Git repository, ensuring that new updates, feature releases, and patches are automatically tested and seamlessly deployed to the production server. The application is served via a reliable web server (such as Nginx or Apache) configured with SSL/TLS certificates to enforce secure HTTPS connections for all data transfer.

## 5.2 User Training Strategies
The user training plan will ensure that users, including administrators, staff, and customers, are able to use the application effectively and efficiently.
*   **User Guide:** A comprehensive user guide will be provided to all users, including step-by-step instructions on how to use various features.
*   **Video Tutorials:** Short video tutorials will be created to demonstrate how to perform specific tasks (like creating a service request or issuing an invoice).
*   **In-Person Training Sessions:** The training plan will include in-person training sessions for key garage staff (Mechanics, Receptionists) to provide hands-on training and allow them to ask questions.
*   **Feedback and Continuous Improvement:** Users will be encouraged to provide feedback on the application's functionality. This feedback will be reviewed to continuously improve the system.

## 5.3 User Manual
The Garage Management System is designed to streamline operations. The manual guides users through various features:
*   **Getting Started:** How to navigate the homepage and understand the service offerings.
*   **Customer Registration Page:** Step-by-step instructions for customers to enter their profile and vehicle details.
*   **Customer Dashboard:** Displays active service requests, service history, and billing summaries.
*   **Admin Dashboard:** Comprehensive view of the entire organization, user management, and high-level reporting.
*   **Mechanic Dashboard:** Personalized view showing assigned tasks, job status update forms, and parts request interfaces.
*   **Inventory Dashboard:** Interfaces for stock adjustments, issuing parts to specific task IDs, and reviewing low-stock alerts.

## 5.4 Installation Strategies

### 5.4.1 End-User Access
The process of moving from the current manual system to the new web-based system is straightforward for end-users since no software installation is required on the user's local machine.
1. Firstly, the user must have an internet-connected device (PC, tablet, smartphone).
2. Secondly, launch the browser and navigate to the server by providing the domain name (e.g., `https://www.rohobotgarage.com`).
3. Thirdly, the server processes the request and provides the login or landing page.
4. Then, the user can register or directly log in using their credentials.
*Remark: Internet connection is mandatory to access the cloud-hosted system.*

### 5.4.2 Developer Local Setup
For developers and administrators setting up the system locally, the process is streamlined using Composer scripts. We have configured a unified setup script in `composer.json` that handles all dependencies and environment configurations. By running the following command in the terminal:
```bash
composer run setup
```
This single command executes the following necessary steps behind the scenes:
1. `composer install` (Installs all PHP dependencies including Laravel framework, Breeze, and Excel)
2. Copies `.env.example` to `.env` for environment configuration
3. `php artisan key:generate` (Generates the application security key)
4. `php artisan migrate --force` (Runs the database migrations)
5. `npm install` (Installs front-end dependencies like TailwindCSS and Alpine.js)
6. `npm run build` (Compiles the front-end assets via Vite)

---

# CHAPTER SIX: SYSTEM MAINTENANCE STRATEGY

## 6.1 System modification strategy
The system modification strategy for the Garage Management System is based on Agile principles and continuous feedback. As the business grows or user needs change, modifications are planned in short iterative cycles. Any requests for new features (e.g., supporting new vehicle models, generating new financial report formats) or bug reports are logged in an issue tracker. Critical security patches or major bugs are prioritized for immediate hotfixes, while general enhancements are planned for scheduled version releases. All modifications undergo rigorous testing in a localized staging environment before being pushed to the live production environment to prevent operational disruptions.

## 6.2 Backup and Recovery Strategy
Regularly backing up the database is crucial to prevent data loss in case of a security breach or system failure. This involves creating a backup of the database at regular intervals and storing it in a secure off-site location.
*   **Full Back Up:** A full backup involves creating a complete copy of all data, including application code, configurations, and user information. Full backups are performed on a weekly basis, providing a comprehensive snapshot of the entire system for complete restoration in the event of a catastrophic failure.
*   **Incremental Backup:** Incremental backups capture only the changes or additions made since the last backup. Daily incremental backups are conducted to capture recent changes, reducing backup times and storage requirements while ensuring that recent service records and payments are protected.

---

# CHAPTER SEVEN: CONCLUSION AND RECOMMENDATION

## 7.1 Conclusion
The Web-Based Garage Management System is a comprehensive solution designed to streamline and optimize automotive maintenance operations. This innovative system was developed to address the challenges and inefficiencies inherent in traditional manual, paper-based management approaches.

The system provides a user-friendly and efficient platform that enables seamless communication and coordination between customers, mechanics, receptionists, and administrators. By leveraging the power of modern web technologies, the system revolutionizes the way maintenance services are requested, scheduled, billed, and executed. 

Key features include efficient online service requests, centralized job scheduling, comprehensive inventory tracking, and robust reporting. By implementing this system, Rohobot Garage can experience a significant improvement in efficiency, optimize resource allocation, enhance customer satisfaction, and reduce administrative overhead.

## 7.2 Recommendations
The successful implementation of the system has laid a strong foundation for optimizing garage services. To ensure continued evolution, the project team recommends the following:
1.  **Multi-Language Support:** Expand the system's capabilities to support multiple local languages (e.g., Amharic). This will improve accessibility and user experience for a broader customer base and staff members.
2.  **Loyalty and Reward Program:** Introduce a reward points system to incentivize customers to utilize the garage consistently. Rewards could be offered for regular maintenance visits.
3.  **Live Payment Gateway:** Transition the Chapa payment integration from the sandbox (test) mode to the live production mode to securely handle real digital financial transactions from customers.
4.  **Advanced Mobile Access:** Develop dedicated native mobile applications (iOS and Android) for Mechanics and Customers to provide native push notifications and easier data entry capabilities on the workshop floor.
5.  **Security Audits:** Conduct regular security audits and keep the server OS, PHP version, and Laravel framework updated to protect against emerging vulnerabilities.

---

# REFERENCES
[1] Laravel Documentation Team, “Laravel 12.x documentation,” Laravel, 2025. [Online]. Available: https://laravel.com/docs/12.x.
[2] Oracle Corporation, “MySQL 8.4 reference manual,” MySQL, 2025.
[3] "Tutorials point," [Online]. Available: https://www.tutorialspoint.com/.
[4] Chapa, “Chapa API Documentation,” Chapa, 2025. [Online]. Available: https://developer.chapa.co.

---

# APPENDIX

### Sample Code for Authentication Controller

**LoginController.php**
```php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    /**
     * Handle an authentication attempt.
     */
    public function authenticate(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();
            
            // Redirect based on user role
            $role = Auth::user()->role;
            switch ($role) {
                case 'Admin':
                    return redirect()->intended('/admin/dashboard');
                case 'Chief Mechanic':
                case 'Mechanic':
                    return redirect()->intended('/mechanic/dashboard');
                case 'Receptionist':
                    return redirect()->intended('/reception/dashboard');
                case 'Inventory Manager':
                    return redirect()->intended('/inventory/dashboard');
                default:
                    return redirect()->intended('/customer/dashboard');
            }
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }

    /**
     * Log the user out of the application.
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/login')->with('success', 'You have been logged out.');
    }
}
```
