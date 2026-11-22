# Succeeded

## if sent password is correct 
    -- Status-code is 100 and Status is Password_success
## if Sent-verification-code is succeeded 
    -- Status-code is 200 and Status is Code_verified

# failed

## if sent password is incorrect
    -- Status-code is 401 and Status is Password_failure

## if Sent-verification-code is incorrect
    -- Status-code is 401 and Status is Code_failure

# processing

## if verification-code is sent to users
    -- Status-code is 102 and Status is Code_sent