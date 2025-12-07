<?php

class AxisChecksum {

    /**
     * Generate MD5 Checksum
     * * @param array $data The 'Data' array from your request body (excluding the checksum field itself).
     * @return string 32-character MD5 hash
     */
    public static function generate($data) {
        // 1. Construct the input string. 
        // WARNING: Banks usually require specific field ordering for concatenation.
        // Option A: Concatenate Values (Most common for Axis/Indian Banks)
        // You typically need to concatenate values like: channelId . corpCode . amount ...
        
        $inputString = "";
        
        // Example logic: Flatten array and concatenate values
        // You must confirm the EXACT ORDER of fields with Axis Bank support.
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                // Handle arrays (like 'paymentDetails' or 'crn')
                // Usually imploded or the first element is taken.
                // This is a placeholder logic:
                $inputString .= implode('', $value); 
            } else {
                $inputString .= $value;
            }
        }

        // Option B: JSON String (Less common, but possible)
        // $inputString = json_encode($data);

        // 2. Generate MD5 Hash
        return md5($inputString);
    }
}

// --- Usage Example (Based on Get Status API, Page 14) ---

$requestData = [
    "channelid" => "TXB",
    "corpCode"  => "DEMOCORP178",
    "crn"       => ["PRAVIN321456"]
];

// Generate Checksum
$checksum = AxisChecksum::generate($requestData);

// Add to Request
$requestData['checksum'] = $checksum;

// Print Result
echo "Input String (Hypothetical): " . "TXBDEMOCORP178PRAVIN321456" . "\n";
echo "Generated MD5 Checksum: " . $checksum . "\n";
?>