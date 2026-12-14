<?php

require_once __DIR__ . '/../modules/gateways/paghiper/inc/helpers/gateway_functions.php';

$cases = [
    ['12.ABC.345/01DE-35', '12ABC34501DE35', true],
    ['12abc34501de35', '12ABC34501DE35', true],
    ['12ABC34501DE36', '12ABC34501DE36', false],
    ['12ABC34501DE3A', '12ABC34501DE3A', false],
    ['04.252.011/0001-10', '04252011000110', true],
    ['0425201100011A', '0425201100011A', false],
    ['529.982.247-25', '52998224725', true],
    ['52998224724', '52998224724', false],
    ['00000000000000', '00000000000000', false],
    ['', '', false],
];

foreach ($cases as list($input, $normalized, $valid)) {
    if (paghiper_is_tax_id_valid($input) !== $valid || paghiper_clean_tax_id($input) !== $normalized) {
        throw new RuntimeException("Unexpected tax ID result for: " . $input);
    }
}
