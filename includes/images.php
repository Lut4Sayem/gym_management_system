<?php
// Photos used by the redesign. Drop a file named <key>.jpg (or .png/.webp) into images/
// and it replaces the matching Stitch preview image below.
// shortcut: Stitch-hosted preview URLs can expire, replace them with local files before going live.
const STITCH_IMAGES = [
    'hero' => 'https://lh3.googleusercontent.com/aida/ALJJyrBGCLVqxIqSWBtWZx02-APrtZm9I9psxvr1YZXvKlvSG80Tw4oCMt1tnkM8JQFoEWEf_qYCfhKUGi9n3oomqrtUINPBDJwxJ34RoBKSvi7a6gu8d3TCHo57iWgyBHIHiF6nGoMU5ZfdDklFfnb8cDJZV6PmCKwB4ynLiwHXIGSDnfQVtzaGE9h1mKzt7RgxEcGMDC93TLj8lAe-Dpm6L9qIfUwPUsfXtcvF5OhlEqadJ4E',
    'about' => 'https://lh3.googleusercontent.com/aida/ALJJyrD5bctLFm_mJoeQrb9y0TdLQIB5yDp40pXjePjQmTQ4F33MmawsWDYvA8kDwvfd0yy8Oi4iFyo2g2RDtGWn_sKIEPqGBfv4JY973ajtkJfC8lmwvNCuzLj93GK_vlb9julXB5vrO5B5B6otFV7LBEECsPwlE7BmR_6omOemawh-58_eks3B4j5_jP4KjfXkyH8RkuJDHwhzGm5ZUU9YuWghsMnkoSuvAlVf6Mrlr6IKCkOL',
    'login' => 'https://lh3.googleusercontent.com/aida/ALJJyrAm4kTAnRQv05wfdTj_AB8PBdt6pGb7MMKiO0-tOTGAJekrxl6rloDJmmyor-ekuDUmc_zW4OlHRvG-u55SNuZwtHxIAOBbF-2xznjkazxBEa1X6u1l2rvTUALCnR3Sb9d3rcnlmYkRGS7wuXm5D2GtF9dZAa8PI0Sl84VYK_72Cfit5NAqaLAP-iqG04pwTTu3I6gD6Cx1ieEXSb7ba6kQwSmrxWdjI-YhNosDblIZ1NaV',
    'banner-admin' => 'https://lh3.googleusercontent.com/aida/ALJJyrCRZbo_o5c-z1mNj8YAS4mEntcAWnG4o5oXPbrsOmhr3VKcnlTCuXq1nVNMHkMihfb1TNRcdrXxIc-pj4J3t8vQhw9902tfkR8zw2Ht0r3-V060vZ50wTaefl23YIUHlqRbly3VDywksjszYaCB_9xDdyUHy-ljZEEoYvrvyrBZEDp4TepzOdjjX408_aGhsVxbJdOy5Hn9apkTZ8HEXouCsWfdLELI3xYVDsaXFZBhzUCTCn59GUTGPA',
    'banner-reception' => 'https://lh3.googleusercontent.com/aida/ALJJyrCRZbo_o5c-z1mNj8YAS4mEntcAWnG4o5oXPbrsOmhr3VKcnlTCuXq1nVNMHkMihfb1TNRcdrXxIc-pj4J3t8vQhw9902tfkR8zw2Ht0r3-V060vZ50wTaefl23YIUHlqRbly3VDywksjszYaCB_9xDdyUHy-ljZEEoYvrvyrBZEDp4TepzOdjjX408_aGhsVxbJdOy5Hn9apkTZ8HEXouCsWfdLELI3xYVDsaXFZBhzUCTCn59GUTGPA',
    'banner-trainer' => 'https://lh3.googleusercontent.com/aida/ALJJyrCRZbo_o5c-z1mNj8YAS4mEntcAWnG4o5oXPbrsOmhr3VKcnlTCuXq1nVNMHkMihfb1TNRcdrXxIc-pj4J3t8vQhw9902tfkR8zw2Ht0r3-V060vZ50wTaefl23YIUHlqRbly3VDywksjszYaCB_9xDdyUHy-ljZEEoYvrvyrBZEDp4TepzOdjjX408_aGhsVxbJdOy5Hn9apkTZ8HEXouCsWfdLELI3xYVDsaXFZBhzUCTCn59GUTGPA',
    'banner-member' => 'https://lh3.googleusercontent.com/aida/ALJJyrCRZbo_o5c-z1mNj8YAS4mEntcAWnG4o5oXPbrsOmhr3VKcnlTCuXq1nVNMHkMihfb1TNRcdrXxIc-pj4J3t8vQhw9902tfkR8zw2Ht0r3-V060vZ50wTaefl23YIUHlqRbly3VDywksjszYaCB_9xDdyUHy-ljZEEoYvrvyrBZEDp4TepzOdjjX408_aGhsVxbJdOy5Hn9apkTZ8HEXouCsWfdLELI3xYVDsaXFZBhzUCTCn59GUTGPA',
    'action-register' => 'https://lh3.googleusercontent.com/aida/ALJJyrBGCLVqxIqSWBtWZx02-APrtZm9I9psxvr1YZXvKlvSG80Tw4oCMt1tnkM8JQFoEWEf_qYCfhKUGi9n3oomqrtUINPBDJwxJ34RoBKSvi7a6gu8d3TCHo57iWgyBHIHiF6nGoMU5ZfdDklFfnb8cDJZV6PmCKwB4ynLiwHXIGSDnfQVtzaGE9h1mKzt7RgxEcGMDC93TLj8lAe-Dpm6L9qIfUwPUsfXtcvF5OhlEqadJ4E',
    'action-members' => 'https://lh3.googleusercontent.com/aida/ALJJyrD5bctLFm_mJoeQrb9y0TdLQIB5yDp40pXjePjQmTQ4F33MmawsWDYvA8kDwvfd0yy8Oi4iFyo2g2RDtGWn_sKIEPqGBfv4JY973ajtkJfC8lmwvNCuzLj93GK_vlb9julXB5vrO5B5B6otFV7LBEECsPwlE7BmR_6omOemawh-58_eks3B4j5_jP4KjfXkyH8RkuJDHwhzGm5ZUU9YuWghsMnkoSuvAlVf6Mrlr6IKCkOL',
    'action-receipt' => 'https://lh3.googleusercontent.com/aida/ALJJyrDCRFR_wmrzd0y1u_teg-uuPnHtHx6whqKnlgIygLPBg9JTTkD78Fm4UOiw7sVwZsxOcAA9VWjhYMo3NtafJHDolLiEJQ_NdjIimWPF9vnYR0v3kJ3bQwU0WHxlQxZ0m-9vsyAZy4_X4pLjtyq21QzDLmZIlhj0wDxp9MGcTnGYouSrE-8IVf7vI-VJ2r4yBxlJqkP2qM2AJoiI7l-IjrkK52HlzgMj7pAKurCnClBT40i7DHOyMOhA',
    'equipment-treadmill' => 'https://lh3.googleusercontent.com/aida/ALJJyrDXWKGBZPp6d8__--zLYYTsTtK_c6A02Z294nDyXrU2omvhaNaSDVDjIVj8_NY1D9vuu28J_GuMmZyZx-LE55jZR6St2kzPP_mBb4snMx5MLpesHsUiVfDSndSywKp-vyZOf_x-ZjCPUo4EOBP1CqtW0coaCTUpWUfdJsEACjUXDx1gNBKEny2ws0LjzHQqllWxZNuZpPAVk-VPM6AAJf_1rWaw1HcAtLZDLUsH7llEoNk1JxHT4hyOKw',
    'equipment-dumbbell-set' => 'https://lh3.googleusercontent.com/aida/ALJJyrDCRFR_wmrzd0y1u_teg-uuPnHtHx6whqKnlgIygLPBg9JTTkD78Fm4UOiw7sVwZsxOcAA9VWjhYMo3NtafJHDolLiEJQ_NdjIimWPF9vnYR0v3kJ3bQwU0WHxlQxZ0m-9vsyAZy4_X4pLjtyq21QzDLmZIlhj0wDxp9MGcTnGYouSrE-8IVf7vI-VJ2r4yBxlJqkP2qM2AJoiI7l-IjrkK52HlzgMj7pAKurCnClBT40i7DHOyMOhA',
    'equipment-bench-press' => 'https://lh3.googleusercontent.com/aida/ALJJyrBMLquAB-CVY3FyGcJKWTa2CjFT__nhq5MNnahfch8OK1hRr9NVNOHIcELt_RcnmJ5QpaY26MRM8ak4Nov_6u54eVko4kEz8T9efymBFIHvzePtwj4W5U6O6tPzpSr0FCGQN-NAjF6Uqm5ikyA97JP1oKApDxSw3Ol81lUIJbURv4FnlLM3szqSyvTlj_3Qf4fJVy20bx4J-H_pJLqoZ_h6TojbYcFjRcXda538yTfYOVPTdao',
    'equipment-elliptical-trainer' => 'https://lh3.googleusercontent.com/aida/ALJJyrDOwyaKs_1LaAovFItioxHN8CiTCgrm6fQV8dEpZqTnX7Nn4B1QzMM-yDMlfBNC6RitH0eXGXRI09NQaC8fdgMzz1Urqy8cJaUntrSnRzoC5VEswHwoPpnCyU8AuBMN8fjAdlklmpIN02a8-PchZceBtY2FMYePKxg_A0IdbslCJOX7Wqty9eB65MCV8ovhZfiKfYjYblEdyz46OYmwjwfc5G3kEWpWQNQY1JXu6STNpLXHlnHECWdLmjY',
    'equipment-pull-up-bar' => 'https://lh3.googleusercontent.com/aida/ALJJyrCoOmY2XmsTTwwoRDBY1LHT_IwSTfFz7SSpwhByVT2SzIjjFZCjQRljdAmVhMPW7A6-UYCsIGSUEMp2oQ8MpELzL9oVVI1HkqAboe-zGi3wo02a-xr0mvJa7cF9DjEKxJNwMRnuEP6FgOdOf7JGh8pyU9O3iZskLlQBUqoqZDBcpmg5zQc12DIkMrVcYDqorCLpCQS-5eiGHTyPRV0lfhMv7ggy_LZB-QQwzkFYIlQORHE4D06W',
    'user-2' => 'https://lh3.googleusercontent.com/aida/ALJJyrDPcO9IKcgZo_3rr6YwpMhBQtx3A8aC9L0eSIuwKF76MxjcySiTUQo4kBj4JeTlwDcczMNFjfsFXP_UYhQ7OmK3L-lKVlbmtPDb1QDFPt174aGCl9HO3Od7yqzaxxAlzlWWloWSvg9ShdD6R7NnJF4175jtBWn9nb-HwKnbbmATlsrr5bv2DCxct8zYyErOQIYq03yrk0OQic3RVS4fZJtrh4lpui3dN0cK-TIKHe_21F91emVplQ',
    'user-3' => 'https://lh3.googleusercontent.com/aida/ALJJyrDxHJHRWKGP1zfLNwfDlQKdunpR-2kID8IXiUf3d_I2Wgllz4zjXOaZxd3DnRrqqrE6UYPz7npQWiDV-wafhqPsx7v-_oyHBL3gb3sCWQWLWHlwGVf83AxPIe-hv4GdENs2qcEqupGEgz7JxIxFrRrDtvHNk4sO93OnSjYvx2leZDPneBxhgSs5vjzV0FaVJILrPRyN3XnpfVvzMVCuWPv5QWSZ4_FJGSZrvCpbpYgn7cgmTuDe',
    'user-4' => 'https://lh3.googleusercontent.com/aida/ALJJyrDE7mJ-G-WC84yLa8hMryi6m2rTBiqiuRbE0nI3roIELeSK8g0E2sr4xdoMHDT_bx9XW7uuYGi92l7nyZZm6G-m2fI3Evv7AmFEy0MP1Y_Zp84L2DhET2rAj9_HrTbfXr5_-NLUgIipSuxfxax2c0KPJxBwVUMZbbw8VUKMlKVR9FAdrsYPPVr5Nexy-jMD8uifdoz9UK3kg-fwCTUi6lxRBx1Yb9lP9z9Y22mw4HWgLcETiRMq7f1s',
    'user-5' => 'https://lh3.googleusercontent.com/aida/ALJJyrBscsheYr6esc-LqF74HCjNm_YdoMpC8ZZUloiFB23_pH75rNeCr0fX4jgVmZGCeaZJD-C7RDmV0wIEAQzyoocCQMuWY8uMeJtpcsV26zalxiBJfQvnIUpvacuts0Fu9UIcTbOMU_2W3zS4NGkU8zEh1weCJrO62s8V150aylYhuiU6iWJ1UDtmDjEj_b40_i5RQEPmd3NbTv6xoJ8p1zWOXTS2dkIqczcVnEeip9SgG0LRwAQRXa_5',
    'user-6' => 'https://lh3.googleusercontent.com/aida/ALJJyrA0O67VC8122jCNRiEXT_mZz7hPUkSTwytpc4wtHHg0a0PG5I30B66USV3Ms2LywsZ3aYgA_jF8VLi0-LQORFR5aRQ-nbWYpV-Rph52-jnj_SenVGBQpxFOMkV7uZTdlOfigTqgV5vYdUBnd8VzjTJTo0ZYwZTinUPDa9KrvvjpPoiXStJ38J6zWqbtA3KTrEmTFvZWLadd9tAJaHLnEEVJiH2yvuGOTjzVGLtytNUkjAd6e7NZ5g',
    'user-7' => 'https://lh3.googleusercontent.com/aida/ALJJyrDBA2KYDroIr9MwG3rtRQrFIVT3nAXlKsD_Dz_Rtg7WUwGWrdIE5dDMPhkm-DlxrLvgq3dmTSQ5_DxwxBpVhVCViRLxEHrqVTWN6JA6268qqDq_wHIg8nobh77TyIgBOsnA1gwxfoPSzz1BQAQrvf7dM5F_6Wpv0qnlQAeBsRTCAHP1Mv4i7lioxLwMQDc0Ol-LXV36cIny6RwUvJXwyLLoPW3B_hP_i8krBK5cpGUi0dxXCx-hlg',
    'user-12' => 'https://lh3.googleusercontent.com/aida/ALJJyrDvBnknIJeqUJmcKbgkwMX22S47iSFO5xDhX0A_7GYUaKqXwizzXDi_I1SssfxexHWMKh1HK7biGF66E6rKhbZADWiT0l-PiPL_k_zuA5KCAKjx-EFvQ-nCOfZ-iSvzDfpyAnDUOOOovrp-c9JDcGAtj3WGoxDI5FPyYzBGjfa8kmTRX7dlPFffQ54MGFT3mRV_hlPOIKo5TkqNJ5XlxLt5i3bG5-p1qxWZVAV_se81gBbTX8yCPA',
    'user-17' => 'https://lh3.googleusercontent.com/aida/ALJJyrC5T38x5C9TOO6EU9jgmkzx38r2g79K-LsJs79RgmZi5KpHdqDY1-Cq8nwglucVeSGPNrp1xqo8y13-KGSkzqZClmNS3koTaR-b5uqxYg8y77KyXMO5f3uO4cGz-xVq2PUu7TV_hiTBHtIo3t3NNXKJ6t5LqMt3EqT-MDwvkpvflZXehwGEnuf9QMgWx_FqNLlb-az3DeC30s48TtSE4tU1hvT4Yxu1IMePc0WG-hoYOwIO41-2oatZgg',
    'user-22' => 'https://lh3.googleusercontent.com/aida/ALJJyrD0mUEzk227u5ZYlYZpHhOzYIJSSasoq291_K0HPe0wkGtpVcCT41b6HDOZ-yOyMcVyvyNuwjecXjTsD93ZHuL9m3ItsM_q5qaQPTCH5q7fqDz0ouYDWZp4GAoV2Rrg86-PzuHBdmdsyR4Ikijw8axt4dTHFVe1_xcHK5Gu9Z8PVoL3N1_6mUVOgDE894rQ4j75RiTA7t1_aIFGYBniYjUVUH0F1LzaE-lTl3YF5jnrXTnZzBLlyA',
];

// URL of the photo for $key, or null if there is none (callers then show initials or a plain tile).
function img(string $key, string $base = ''): ?string
{
    foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
        if (is_file(__DIR__ . "/../images/$key.$ext")) {
            return $base . "images/$key.$ext";
        }
    }
    return STITCH_IMAGES[$key] ?? null;
}

// "Dumbbell Set" -> "equipment-dumbbell-set"
function equipment_img_key(string $name): string
{
    return 'equipment-' . trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-');
}
