<?php

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');


error_reporting(0);
ini_set('display_errors', 0);


// OPTIONS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}


// ONLY POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    echo json_encode([
        "status" => "error",
        "message" => "Invalid request method"
    ]);

    exit();
}



// CLEAN FUNCTION
function clean_input($data)
{
    if (is_array($data)) {
        return implode(", ", array_map('clean_input', $data));
    }

    return htmlspecialchars(
        trim($data ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}



// GET DATA

$raw = file_get_contents("php://input");

$post = json_decode($raw, true);


if (empty($post)) {
    $post = $_POST;
}




// BASIC DETAILS

$name = clean_input($post['name'] ?? '');

$email = strtolower(
    trim(
        clean_input($post['email'] ?? '')
    )
);


$company = clean_input($post['company'] ?? '');

$phone = clean_input($post['phone'] ?? '');


// CONTACT DETAILS (Landline / Phone Number)

$contactType = clean_input($post['contactType'] ?? '');

$code = clean_input($post['code'] ?? '');

$number = clean_input($post['number'] ?? '');

$extension = clean_input($post['extension'] ?? '');


if ($contactType === '') {
    $contactType = 'Phone Number';
}


// full dialable number; posted 'phone' already holds this

$fullNumber = $phone;

if ($fullNumber === '') {
    $fullNumber = trim($code . $number);
}

if ($number === '' && $phone !== '') {
    $number = $phone;
}


// build the contact section for the email

if ($contactType === 'Landline') {

    $contactBlock  = "Contact Type: Landline\n";
    $contactBlock .= "Landline Number: $number\n";
    $contactBlock .= "Extension: " . ($extension !== '' ? $extension : 'N/A');

} else {

    $contactBlock  = "Contact Type: $contactType\n";
    $contactBlock .= "Country / Extension Code: $code\n";
    $contactBlock .= "Contact Number: $number\n";
    $contactBlock .= "Full Number: $fullNumber";

}




// QUIZ DETAILS

$businessType = clean_input(
    $post['bizType']
    ??
    $post['businessType']
    ??
    ''
);



$revenue = clean_input(
    $post['revenue']
    ??
    $post['annualRevenue']
    ??
    ''
);



// AUDIT DETAILS

$leaks = clean_input(
    $post['leaks']
    ??
    $post['auditScope']
    ??
    $post['audit']
    ??
    $post['auditType']
    ??
    ''
);





// EMAIL VALIDATION

if(empty($email)){

    echo json_encode([
        "status"=>"error",
        "message"=>"Email required"
    ]);

    exit();

}



if(!filter_var($email,FILTER_VALIDATE_EMAIL)){

    echo json_encode([
        "status"=>"error",
        "message"=>"Invalid email"
    ]);

    exit();

}




// SAVE CSV

$file = __DIR__."/leads.csv";

$exists = file_exists($file);


$fp = fopen($file,'a');


if(!$exists){

    fputcsv($fp,[

        "Timestamp",
        "Name",
        "Email",
        "Company",
        "Phone",
        "Business Type",
        "Revenue",
        "Audit Required"

    ]);

}



fputcsv($fp,[

    date("Y-m-d H:i:s"),
    $name,
    $email,
    $company,
    $phone,
    $businessType,
    $revenue,
    $leaks

]);


fclose($fp);





// SEND MAIL


date_default_timezone_set('Asia/Kolkata');


$submittedAt = date("d-m-Y h:i A");



$to = "sriethiraj@getnos.io, seetharaman@getnos.io";



// SUBJECT

$subject = "New-valueback-funnel";





// NORMAL MAIL FORMAT

$message = "NEW VALUEBACK LEAD

Name: $name
Email: $email
Company: $company
$contactBlock
Business Type: $businessType
Annual Revenue: $revenue
Audit Required: $leaks
Submitted: $submittedAt";





$headers  = "MIME-Version: 1.0\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
$headers .= "From: ValueBack AI <hello@getnos.io>\r\n";
$headers .= "Reply-To: ".$email."\r\n";





$mail = mail(
    $to,
    $subject,
    $message,
    $headers
);




if(!$mail){

    echo json_encode([

        "status"=>"error",
        "message"=>"Mail sending failed"

    ]);

    exit();

}




echo json_encode([

    "status"=>"success",
    "message"=>"Lead submitted successfully"

]);


exit();

?>