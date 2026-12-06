<?php
declare(strict_types=1);

/**
 * RouteTech Bounded Catalog Expansion.
 *
 * Provides exactly 18 generic editable planning DeviceDefinitions for studio
 * schematic and spatial planning. Specifications represent honest planning profiles
 * without fictitious CPU/RAM/benchmark metrics or real manufacturer attribution.
 */
function rt_seed_catalog_expansion(): array
{
    $port = static fn(
        string $id,
        string $label,
        string $connector,
        string $direction,
        string $signal,
        ?string $role = null
    ): array => [
        'id' => $id,
        'label' => $label,
        'connector' => $connector,
        'direction' => $direction,
        'signal' => $signal,
        'protocol' => null,
        'role' => $role,
        'verified' => false,
    ];

    $makePorts = static function(
        int $count,
        string $prefix,
        string $labelPrefix,
        string $connector,
        string $direction,
        string $signal,
        ?string $role = null,
        int $start = 1
    ) use ($port): array {
        $ports = [];
        for ($i = 0; $i < $count; $i++) {
            $num = $start + $i;
            $padded = sprintf('%02d', $num);
            $ports[] = $port(
                "{$prefix}-{$padded}",
                "{$labelPrefix} {$num}",
                $connector,
                $direction,
                $signal,
                $role
            );
        }
        return $ports;
    };

    $definitions = [];

    // ==========================================
    // 1. COMPUTERS & DISPLAYS (category), computer (kind)
    // ==========================================

    // 1.1 Mini PC — 12 connectors
    $pcMiniPorts = array_merge(
        $makePorts(4, 'usb-a', 'USB-A Host', 'USB-A', 'bidirectional', 'data', 'host'),
        $makePorts(2, 'usb-c', 'USB-C Host', 'USB-C', 'bidirectional', 'data', 'host'),
        $makePorts(2, 'hdmi-out', 'HDMI OUT', 'HDMI', 'out', 'video', 'source'),
        [$port('dp-out-01', 'DisplayPort OUT', 'DisplayPort', 'out', 'video', 'source')],
        [$port('lan-01', 'Gigabit Ethernet LAN', 'RJ45', 'bidirectional', 'data', null)],
        [$port('headphone-out-01', '3.5mm Headphone OUT', 'TRS 3.5mm', 'out', 'audio', 'source')],
        [$port('power-in', 'DC Power IN', 'DC barrel', 'in', 'power', 'sink')]
    );
    $definitions[] = [
        'id' => 'planning-pc-mini',
        'name' => 'Mini PC',
        'brand' => 'Generic',
        'model' => 'Mini PC Planning Profile',
        'category' => 'Computers & Displays',
        'kind' => 'computer',
        'description' => 'Generic Mini PC planning profile for compact workstation roles. Configuration includes ' . count($pcMiniPorts) . ' total connectors (including power); optional expansion cards may be needed. Adjust the ports and dimensions to your actual hardware.',
        'image' => 'assets/images/equipment/computer.webp',
        'verification' => 'unknown',
        'dimensions' => ['width' => 0.125, 'depth' => 0.125, 'height' => 0.045],
        'ports' => $pcMiniPorts,
        'specs' => [
            'Brand' => 'Generic',
            'Model' => 'Mini PC Planning Profile',
            'Equipment Status' => 'Generic planning profile',
            'Dimensions' => 'Estimated envelope for layout planning; measure actual equipment',
            'Total Connectors' => count($pcMiniPorts) . ' connectors (total includes power)',
            'Expansion Cards' => 'Optional; confirm the installed I/O cards on your hardware',
            'Form Factor' => 'Ultra-compact mini desktop',
            'Data status' => 'Generic planning profile; adjust configuration and optional expansion cards to actual hardware',
        ],
        'ownerId' => null,
    ];

    // 1.2 Office Desktop PC — 14 connectors
    $pcOfficePorts = array_merge(
        $makePorts(6, 'usb-a', 'USB-A Host', 'USB-A', 'bidirectional', 'data', 'host'),
        [$port('usb-c-01', 'USB-C Host', 'USB-C', 'bidirectional', 'data', 'host')],
        [$port('hdmi-out-01', 'HDMI OUT', 'HDMI', 'out', 'video', 'source')],
        [$port('dp-out-01', 'DisplayPort OUT', 'DisplayPort', 'out', 'video', 'source')],
        [$port('lan-01', 'Gigabit Ethernet LAN', 'RJ45', 'bidirectional', 'data', null)],
        [
            $port('line-in-01', '3.5mm Line IN', 'TRS 3.5mm', 'in', 'audio', 'sink'),
            $port('mic-in-01', '3.5mm Mic IN', 'TRS 3.5mm', 'in', 'audio', 'sink'),
            $port('line-out-01', '3.5mm Line OUT', 'TRS 3.5mm', 'out', 'audio', 'source'),
        ],
        [$port('power-in', 'AC Power IN', 'IEC C13/C14', 'in', 'power', 'sink')]
    );
    $definitions[] = [
        'id' => 'planning-pc-office',
        'name' => 'Office Desktop PC',
        'brand' => 'Generic',
        'model' => 'Office Desktop PC Planning Profile',
        'category' => 'Computers & Displays',
        'kind' => 'computer',
        'description' => 'Generic Office Desktop PC planning profile for standard administration and monitoring. Configuration includes ' . count($pcOfficePorts) . ' total connectors (including power); optional expansion cards may be needed. Adjust the ports and dimensions to your actual hardware.',
        'image' => 'assets/images/equipment/pc-office.webp',
        'verification' => 'unknown',
        'dimensions' => ['width' => 0.155, 'depth' => 0.340, 'height' => 0.350],
        'ports' => $pcOfficePorts,
        'specs' => [
            'Brand' => 'Generic',
            'Model' => 'Office Desktop PC Planning Profile',
            'Equipment Status' => 'Generic planning profile',
            'Dimensions' => 'Estimated envelope for layout planning; measure actual equipment',
            'Total Connectors' => count($pcOfficePorts) . ' connectors (total includes power)',
            'Expansion Cards' => 'Optional; confirm the installed I/O cards on your hardware',
            'Form Factor' => 'Desktop tower',
            'Data status' => 'Generic planning profile; adjust configuration and optional expansion cards to actual hardware',
        ],
        'ownerId' => null,
    ];

    // 1.3 Creator Workstation PC — 22 connectors
    $pcCreatorPorts = array_merge(
        $makePorts(8, 'usb-a', 'USB-A Host', 'USB-A', 'bidirectional', 'data', 'host'),
        $makePorts(4, 'usb-c', 'USB-C Host', 'USB-C', 'bidirectional', 'data', 'host'),
        [$port('hdmi-out-01', 'HDMI OUT', 'HDMI', 'out', 'video', 'source')],
        $makePorts(3, 'dp-out', 'DisplayPort OUT', 'DisplayPort', 'out', 'video', 'source'),
        $makePorts(2, 'lan', 'Gigabit Ethernet LAN', 'RJ45', 'bidirectional', 'data', null),
        [
            $port('line-in-01', '3.5mm Line IN', 'TRS 3.5mm', 'in', 'audio', 'sink'),
            $port('mic-in-01', '3.5mm Mic IN', 'TRS 3.5mm', 'in', 'audio', 'sink'),
            $port('line-out-01', '3.5mm Line OUT', 'TRS 3.5mm', 'out', 'audio', 'source'),
        ],
        [$port('power-in', 'AC Power IN', 'IEC C13/C14', 'in', 'power', 'sink')]
    );
    $definitions[] = [
        'id' => 'planning-pc-creator',
        'name' => 'Creator Workstation PC',
        'brand' => 'Generic',
        'model' => 'Creator Workstation PC Planning Profile',
        'category' => 'Computers & Displays',
        'kind' => 'computer',
        'description' => 'Generic Creator Workstation PC planning profile for multimedia production. Configuration includes ' . count($pcCreatorPorts) . ' total connectors (including power); optional expansion cards may be needed. Adjust the ports and dimensions to your actual hardware.',
        'image' => 'assets/images/equipment/pc-tower.webp',
        'verification' => 'unknown',
        'dimensions' => ['width' => 0.210, 'depth' => 0.470, 'height' => 0.450],
        'ports' => $pcCreatorPorts,
        'specs' => [
            'Brand' => 'Generic',
            'Model' => 'Creator Workstation PC Planning Profile',
            'Equipment Status' => 'Generic planning profile',
            'Dimensions' => 'Estimated envelope for layout planning; measure actual equipment',
            'Total Connectors' => count($pcCreatorPorts) . ' connectors (total includes power)',
            'Expansion Cards' => 'Optional; confirm the installed I/O cards on your hardware',
            'Form Factor' => 'Mid-tower workstation',
            'Data status' => 'Generic planning profile; adjust configuration and optional expansion cards to actual hardware',
        ],
        'ownerId' => null,
    ];

    // 1.4 Streaming & Capture PC — 26 connectors
    $pcStreamingPorts = array_merge(
        $makePorts(10, 'usb-a', 'USB-A Host', 'USB-A', 'bidirectional', 'data', 'host'),
        $makePorts(4, 'usb-c', 'USB-C Host', 'USB-C', 'bidirectional', 'data', 'host'),
        $makePorts(2, 'hdmi-out', 'HDMI OUT', 'HDMI', 'out', 'video', 'source'),
        $makePorts(2, 'dp-out', 'DisplayPort OUT', 'DisplayPort', 'out', 'video', 'source'),
        $makePorts(2, 'hdmi-in', 'HDMI Capture IN', 'HDMI', 'in', 'video', 'sink'),
        $makePorts(2, 'lan', 'Gigabit Ethernet LAN', 'RJ45', 'bidirectional', 'data', null),
        [
            $port('line-in-01', '3.5mm Line IN', 'TRS 3.5mm', 'in', 'audio', 'sink'),
            $port('mic-in-01', '3.5mm Mic IN', 'TRS 3.5mm', 'in', 'audio', 'sink'),
            $port('line-out-01', '3.5mm Line OUT', 'TRS 3.5mm', 'out', 'audio', 'source'),
        ],
        [$port('power-in', 'AC Power IN', 'IEC C13/C14', 'in', 'power', 'sink')]
    );
    $definitions[] = [
        'id' => 'planning-pc-streaming',
        'name' => 'Streaming & Capture PC',
        'brand' => 'Generic',
        'model' => 'Streaming & Capture PC Planning Profile',
        'category' => 'Computers & Displays',
        'kind' => 'computer',
        'description' => 'Generic Streaming & Capture PC planning profile with dedicated multi-channel capture interfaces. Configuration includes ' . count($pcStreamingPorts) . ' total connectors (including power); optional expansion cards may be needed. Adjust the ports and dimensions to your actual hardware.',
        'image' => 'assets/images/equipment/pc-tower.webp',
        'verification' => 'unknown',
        'dimensions' => ['width' => 0.220, 'depth' => 0.480, 'height' => 0.465],
        'ports' => $pcStreamingPorts,
        'specs' => [
            'Brand' => 'Generic',
            'Model' => 'Streaming & Capture PC Planning Profile',
            'Equipment Status' => 'Generic planning profile',
            'Dimensions' => 'Estimated envelope for layout planning; measure actual equipment',
            'Total Connectors' => count($pcStreamingPorts) . ' connectors (total includes power)',
            'Expansion Cards' => 'Optional; confirm the installed I/O cards on your hardware',
            'Form Factor' => 'Full-tower production workstation',
            'Data status' => 'Generic planning profile; adjust configuration and optional expansion cards to actual hardware',
        ],
        'ownerId' => null,
    ];

    // 1.5 Multi-display Workstation PC — 24 connectors
    $pcMultiDisplayPorts = array_merge(
        $makePorts(8, 'usb-a', 'USB-A Host', 'USB-A', 'bidirectional', 'data', 'host'),
        $makePorts(2, 'usb-c', 'USB-C Host', 'USB-C', 'bidirectional', 'data', 'host'),
        $makePorts(6, 'dp-out', 'DisplayPort OUT', 'DisplayPort', 'out', 'video', 'source'),
        $makePorts(2, 'hdmi-out', 'HDMI OUT', 'HDMI', 'out', 'video', 'source'),
        $makePorts(2, 'lan', 'Gigabit Ethernet LAN', 'RJ45', 'bidirectional', 'data', null),
        [
            $port('line-in-01', '3.5mm Line IN', 'TRS 3.5mm', 'in', 'audio', 'sink'),
            $port('mic-in-01', '3.5mm Mic IN', 'TRS 3.5mm', 'in', 'audio', 'sink'),
            $port('line-out-01', '3.5mm Line OUT', 'TRS 3.5mm', 'out', 'audio', 'source'),
        ],
        [$port('power-in', 'AC Power IN', 'IEC C13/C14', 'in', 'power', 'sink')]
    );
    $definitions[] = [
        'id' => 'planning-pc-multidisplay',
        'name' => 'Multi-display Workstation PC',
        'brand' => 'Generic',
        'model' => 'Multi-display Workstation PC Planning Profile',
        'category' => 'Computers & Displays',
        'kind' => 'computer',
        'description' => 'Generic Multi-display Workstation PC planning profile for command centers and multiview arrays. Configuration includes ' . count($pcMultiDisplayPorts) . ' total connectors (including power); optional expansion cards may be needed. Adjust the ports and dimensions to your actual hardware.',
        'image' => 'assets/images/equipment/pc-tower.webp',
        'verification' => 'unknown',
        'dimensions' => ['width' => 0.220, 'depth' => 0.480, 'height' => 0.465],
        'ports' => $pcMultiDisplayPorts,
        'specs' => [
            'Brand' => 'Generic',
            'Model' => 'Multi-display Workstation PC Planning Profile',
            'Equipment Status' => 'Generic planning profile',
            'Dimensions' => 'Estimated envelope for layout planning; measure actual equipment',
            'Total Connectors' => count($pcMultiDisplayPorts) . ' connectors (total includes power)',
            'Expansion Cards' => 'Optional; confirm the installed I/O cards on your hardware',
            'Form Factor' => 'Full-tower graphics workstation',
            'Data status' => 'Generic planning profile; adjust configuration and optional expansion cards to actual hardware',
        ],
        'ownerId' => null,
    ];

    // 1.6 Rackmount Production PC — 28 connectors
    $pcRackPorts = array_merge(
        $makePorts(12, 'usb-a', 'USB-A Host', 'USB-A', 'bidirectional', 'data', 'host'),
        $makePorts(4, 'usb-c', 'USB-C Host', 'USB-C', 'bidirectional', 'data', 'host'),
        $makePorts(4, 'lan', 'Gigabit Ethernet LAN', 'RJ45', 'bidirectional', 'data', null),
        $makePorts(2, 'dp-out', 'DisplayPort OUT', 'DisplayPort', 'out', 'video', 'source'),
        $makePorts(2, 'hdmi-out', 'HDMI OUT', 'HDMI', 'out', 'video', 'source'),
        [$port('serial-control-01', 'DE-9 Serial Control', 'DE-9 serial', 'bidirectional', 'control', null)],
        [
            $port('line-in-01', '3.5mm Line IN', 'TRS 3.5mm', 'in', 'audio', 'sink'),
            $port('line-out-01', '3.5mm Line OUT', 'TRS 3.5mm', 'out', 'audio', 'source'),
        ],
        [$port('power-in', 'AC Power IN', 'IEC C13/C14', 'in', 'power', 'sink')]
    );
    $definitions[] = [
        'id' => 'planning-pc-rack',
        'name' => 'Rackmount Production PC',
        'brand' => 'Generic',
        'model' => 'Rackmount Production PC Planning Profile',
        'category' => 'Computers & Displays',
        'kind' => 'computer',
        'description' => 'Generic Rackmount Production PC planning profile for 19-inch equipment racks. Configuration includes ' . count($pcRackPorts) . ' total connectors (including power); optional expansion cards may be needed. Adjust the ports and dimensions to your actual hardware.',
        'image' => 'assets/images/equipment/pc-rack.webp',
        'verification' => 'unknown',
        'dimensions' => ['width' => 0.483, 'depth' => 0.550, 'height' => 0.177],
        'ports' => $pcRackPorts,
        'specs' => [
            'Brand' => 'Generic',
            'Model' => 'Rackmount Production PC Planning Profile',
            'Equipment Status' => 'Generic planning profile',
            'Dimensions' => 'Estimated envelope for layout planning; measure actual equipment',
            'Total Connectors' => count($pcRackPorts) . ' connectors (total includes power)',
            'Expansion Cards' => 'Optional; confirm the installed I/O cards on your hardware',
            'Rack Units' => '4U',
            'Form Factor' => '19-inch 4U Rackmount Chassis',
            'Data status' => 'Generic planning profile; adjust configuration and optional expansion cards to actual hardware',
        ],
        'ownerId' => null,
    ];

    // ==========================================
    // 2. OTHER 12 PLANNING PROFILES
    // ==========================================

    // 2.1 24-Port Network Switch + 2 Uplinks — 27 connectors
    $switch24Ports = array_merge(
        $makePorts(24, 'lan', 'LAN Port', 'RJ45', 'bidirectional', 'data', null),
        $makePorts(2, 'uplink', 'RJ45 Uplink Port', 'RJ45', 'bidirectional', 'data', null),
        [$port('power-in', 'AC Power IN', 'IEC C13/C14', 'in', 'power', 'sink')]
    );
    $definitions[] = [
        'id' => 'planning-switch-24',
        'name' => '24-Port Network Switch + 2 Uplinks',
        'brand' => 'Generic',
        'model' => '24-Port Network Switch Profile',
        'category' => 'Networking & AV-over-IP',
        'kind' => 'network',
        'description' => 'Generic 24-port managed network switch planning profile with dual RJ45 uplinks. Configuration includes ' . count($switch24Ports) . ' total connectors (including power); adjust the ports and dimensions to your actual hardware.',
        'image' => 'assets/images/equipment/switch-16-poe.webp',
        'verification' => 'unknown',
        'dimensions' => ['width' => 0.440, 'depth' => 0.260, 'height' => 0.044],
        'ports' => $switch24Ports,
        'specs' => [
            'Brand' => 'Generic',
            'Model' => '24-Port Network Switch Profile',
            'Equipment Status' => 'Generic planning profile',
            'Dimensions' => 'Estimated envelope for layout planning; measure actual equipment',
            'Total Connectors' => count($switch24Ports) . ' connectors (total includes power)',
            'Rack Units' => '1U',
            'Data status' => 'Generic planning profile; adjust to actual hardware',
        ],
        'ownerId' => null,
    ];

    // 2.2 48-Port Network Switch + 2 Uplinks — 51 connectors
    $switch48Ports = array_merge(
        $makePorts(48, 'lan', 'LAN Port', 'RJ45', 'bidirectional', 'data', null),
        $makePorts(2, 'uplink-sfp', 'SFP+ Uplink Port', 'SFP+', 'bidirectional', 'data', null),
        [$port('power-in', 'AC Power IN', 'IEC C13/C14', 'in', 'power', 'sink')]
    );
    $definitions[] = [
        'id' => 'planning-switch-48',
        'name' => '48-Port Network Switch + 2 Uplinks',
        'brand' => 'Generic',
        'model' => '48-Port Network Switch Profile',
        'category' => 'Networking & AV-over-IP',
        'kind' => 'network',
        'description' => 'Generic 48-port high-density network switch planning profile with dual SFP+ optical uplinks. Configuration includes ' . count($switch48Ports) . ' total connectors (including power); adjust the ports and dimensions to your actual hardware.',
        'image' => 'assets/images/equipment/network-switch-high-density.webp',
        'verification' => 'unknown',
        'dimensions' => ['width' => 0.442, 'depth' => 0.325, 'height' => 0.044],
        'ports' => $switch48Ports,
        'specs' => [
            'Brand' => 'Generic',
            'Model' => '48-Port Network Switch Profile',
            'Equipment Status' => 'Generic planning profile',
            'Dimensions' => 'Estimated envelope for layout planning; measure actual equipment',
            'Total Connectors' => count($switch48Ports) . ' connectors (total includes power)',
            'Rack Units' => '1U',
            'Data status' => 'Generic planning profile; adjust to actual hardware',
        ],
        'ownerId' => null,
    ];

    // 2.3 16-Port USB Hub — 18 connectors
    $usbHub16Ports = array_merge(
        $makePorts(16, 'usb-a', 'USB-A Downstream', 'USB-A', 'bidirectional', 'data', 'host'),
        [$port('usb-b-upstream', 'USB-B Upstream to Host', 'USB-B', 'bidirectional', 'data', 'device')],
        [$port('power-in', 'DC Power IN', 'DC barrel', 'in', 'power', 'sink')]
    );
    $definitions[] = [
        'id' => 'planning-usb-hub-16',
        'name' => '16-Port USB Hub',
        'brand' => 'Generic',
        'model' => '16-Port USB Hub Profile',
        'category' => 'USB & Docking',
        'kind' => 'hub',
        'description' => 'Generic 16-port high-capacity USB expansion hub planning profile. Configuration includes ' . count($usbHub16Ports) . ' total connectors (including power); adjust the ports and dimensions to your actual hardware.',
        'image' => 'assets/images/equipment/usb-hub-high-density.webp',
        'verification' => 'unknown',
        'dimensions' => ['width' => 0.280, 'depth' => 0.080, 'height' => 0.028],
        'ports' => $usbHub16Ports,
        'specs' => [
            'Brand' => 'Generic',
            'Model' => '16-Port USB Hub Profile',
            'Equipment Status' => 'Generic planning profile',
            'Dimensions' => 'Estimated envelope for layout planning; measure actual equipment',
            'Total Connectors' => count($usbHub16Ports) . ' connectors (total includes power)',
            'Data status' => 'Generic planning profile; adjust to actual hardware',
        ],
        'ownerId' => null,
    ];

    // 2.4 20-Port Workstation Dock — 20 connectors
    $dock20Ports = array_merge(
        $makePorts(8, 'usb-a', 'USB-A Host', 'USB-A', 'bidirectional', 'data', 'host'),
        $makePorts(3, 'usb-c', 'USB-C Host', 'USB-C', 'bidirectional', 'data', 'host'),
        [$port('usb-c-upstream', 'USB-C Upstream to Host', 'USB-C', 'bidirectional', 'data', 'device')],
        $makePorts(2, 'hdmi-out', 'HDMI OUT', 'HDMI', 'out', 'video', 'source'),
        $makePorts(2, 'dp-out', 'DisplayPort OUT', 'DisplayPort', 'out', 'video', 'source'),
        [$port('lan-01', 'Gigabit Ethernet LAN', 'RJ45', 'bidirectional', 'data', null)],
        [$port('headphone-out-01', '3.5mm Headphone OUT', 'TRS 3.5mm', 'out', 'audio', 'source')],
        [$port('mic-in-01', '3.5mm Microphone IN', 'TRS 3.5mm', 'in', 'audio', 'sink')],
        [$port('power-in', 'DC Power IN', 'DC barrel', 'in', 'power', 'sink')]
    );
    $definitions[] = [
        'id' => 'planning-dock-20',
        'name' => '20-Port Workstation Dock',
        'brand' => 'Generic',
        'model' => '20-Port Workstation Dock Profile',
        'category' => 'USB & Docking',
        'kind' => 'hub',
        'description' => 'Generic 20-port workstation docking station planning profile. Configuration includes ' . count($dock20Ports) . ' total connectors (including power); adjust the ports and dimensions to your actual hardware.',
        'image' => 'assets/images/equipment/multiport-dock.webp',
        'verification' => 'unknown',
        'dimensions' => ['width' => 0.240, 'depth' => 0.095, 'height' => 0.035],
        'ports' => $dock20Ports,
        'specs' => [
            'Brand' => 'Generic',
            'Model' => '20-Port Workstation Dock Profile',
            'Equipment Status' => 'Generic planning profile',
            'Dimensions' => 'Estimated envelope for layout planning; measure actual equipment',
            'Total Connectors' => count($dock20Ports) . ' connectors (total includes power)',
            'Data status' => 'Generic planning profile; adjust to actual hardware',
        ],
        'ownerId' => null,
    ];

    // 2.5 16-Input Studio Mixer — 25 connectors
    $mixer16Ports = array_merge(
        $makePorts(16, 'xlr-in', 'XLR Audio IN', 'XLR', 'in', 'audio', 'sink'),
        $makePorts(4, 'xlr-out', 'XLR Audio OUT', 'XLR', 'out', 'audio', 'source'),
        $makePorts(2, 'trs-out', '6.35mm Monitor OUT', 'TRS 6.35mm', 'out', 'audio', 'source'),
        [$port('usb-b-audio', 'USB-B Audio Interface to Host', 'USB-B', 'bidirectional', 'data', 'device')],
        [$port('ip-control-01', 'RJ45 Network Control', 'RJ45', 'bidirectional', 'control', null)],
        [$port('power-in', 'AC Power IN', 'IEC C13/C14', 'in', 'power', 'sink')]
    );
    $definitions[] = [
        'id' => 'planning-mixer-16',
        'name' => '16-Input Studio Mixer',
        'brand' => 'Generic',
        'model' => '16-Input Studio Mixer Profile',
        'category' => 'Audio',
        'kind' => 'mixer',
        'description' => 'Generic 16-input studio audio mixing console planning profile. Configuration includes ' . count($mixer16Ports) . ' total connectors (including power); adjust the ports and dimensions to your actual hardware.',
        'image' => 'assets/images/equipment/audio-mixer-high-density.webp',
        'verification' => 'unknown',
        'dimensions' => ['width' => 0.480, 'depth' => 0.440, 'height' => 0.120],
        'ports' => $mixer16Ports,
        'specs' => [
            'Brand' => 'Generic',
            'Model' => '16-Input Studio Mixer Profile',
            'Equipment Status' => 'Generic planning profile',
            'Dimensions' => 'Estimated envelope for layout planning; measure actual equipment',
            'Total Connectors' => count($mixer16Ports) . ' connectors (total includes power)',
            'Data status' => 'Generic planning profile; adjust to actual hardware',
        ],
        'ownerId' => null,
    ];

    // 2.6 32×16 Digital Stage Box — 51 connectors
    $stageBox32Ports = array_merge(
        $makePorts(32, 'xlr-in', 'Stage XLR IN', 'XLR', 'in', 'audio', 'sink'),
        $makePorts(16, 'xlr-out', 'Stage XLR OUT', 'XLR', 'out', 'audio', 'source'),
        $makePorts(2, 'lan', 'Digital Audio Network RJ45', 'RJ45', 'bidirectional', 'data', null),
        [$port('power-in', 'AC Power IN', 'IEC C13/C14', 'in', 'power', 'sink')]
    );
    $definitions[] = [
        'id' => 'planning-stage-box-32',
        'name' => '32×16 Digital Stage Box',
        'brand' => 'Generic',
        'model' => '32x16 Digital Stage Box Profile',
        'category' => 'Audio',
        'kind' => 'adapter',
        'description' => 'Generic 32x16 digital stage box planning profile with dual digital audio network links. Configuration includes ' . count($stageBox32Ports) . ' total connectors (including power); adjust the ports and dimensions to your actual hardware.',
        'image' => 'assets/images/equipment/stage-box.webp',
        'verification' => 'unknown',
        'dimensions' => ['width' => 0.483, 'depth' => 0.240, 'height' => 0.133],
        'ports' => $stageBox32Ports,
        'specs' => [
            'Brand' => 'Generic',
            'Model' => '32x16 Digital Stage Box Profile',
            'Equipment Status' => 'Generic planning profile',
            'Dimensions' => 'Estimated envelope for layout planning; measure actual equipment',
            'Total Connectors' => count($stageBox32Ports) . ' connectors (total includes power)',
            'Rack Units' => '3U',
            'Data status' => 'Generic planning profile; adjust to actual hardware',
        ],
        'ownerId' => null,
    ];

    // 2.7 8×8 HDMI Matrix — 19 connectors
    $hdmiMatrix8Ports = array_merge(
        $makePorts(8, 'hdmi-in', 'HDMI IN', 'HDMI', 'in', 'video', 'sink'),
        $makePorts(8, 'hdmi-out', 'HDMI OUT', 'HDMI', 'out', 'video', 'source'),
        [$port('ip-control-01', 'RJ45 IP Control', 'RJ45', 'bidirectional', 'control', null)],
        [$port('serial-control-01', 'DE-9 Serial Control', 'DE-9 serial', 'bidirectional', 'control', null)],
        [$port('power-in', 'AC Power IN', 'IEC C13/C14', 'in', 'power', 'sink')]
    );
    $definitions[] = [
        'id' => 'planning-hdmi-matrix-8',
        'name' => '8×8 HDMI Matrix',
        'brand' => 'Generic',
        'model' => '8x8 HDMI Matrix Profile',
        'category' => 'Cameras & Video',
        'kind' => 'switcher',
        'description' => 'Generic 8x8 HDMI matrix switcher planning profile with IP and serial management. Configuration includes ' . count($hdmiMatrix8Ports) . ' total connectors (including power); adjust the ports and dimensions to your actual hardware.',
        'image' => 'assets/images/equipment/video-matrix.webp',
        'verification' => 'unknown',
        'dimensions' => ['width' => 0.440, 'depth' => 0.280, 'height' => 0.044],
        'ports' => $hdmiMatrix8Ports,
        'specs' => [
            'Brand' => 'Generic',
            'Model' => '8x8 HDMI Matrix Profile',
            'Equipment Status' => 'Generic planning profile',
            'Dimensions' => 'Estimated envelope for layout planning; measure actual equipment',
            'Total Connectors' => count($hdmiMatrix8Ports) . ' connectors (total includes power)',
            'Rack Units' => '1U',
            'Data status' => 'Generic planning profile; adjust to actual hardware',
        ],
        'ownerId' => null,
    ];

    // 2.8 16×16 SDI Video Router — 34 connectors
    $sdiRouter16Ports = array_merge(
        $makePorts(16, 'sdi-in', 'SDI Video IN', 'BNC', 'in', 'video', 'sink'),
        $makePorts(16, 'sdi-out', 'SDI Video OUT', 'BNC', 'out', 'video', 'source'),
        [$port('ip-control-01', 'RJ45 IP Control', 'RJ45', 'bidirectional', 'control', null)],
        [$port('power-in', 'AC Power IN', 'IEC C13/C14', 'in', 'power', 'sink')]
    );
    $definitions[] = [
        'id' => 'planning-sdi-router-16',
        'name' => '16×16 SDI Video Router',
        'brand' => 'Generic',
        'model' => '16x16 SDI Video Router Profile',
        'category' => 'Cameras & Video',
        'kind' => 'switcher',
        'description' => 'Generic 16x16 SDI video routing switcher planning profile for broadcast video feeds. Configuration includes ' . count($sdiRouter16Ports) . ' total connectors (including power); adjust the ports and dimensions to your actual hardware.',
        'image' => 'assets/images/equipment/sdi-router.webp',
        'verification' => 'unknown',
        'dimensions' => ['width' => 0.482, 'depth' => 0.200, 'height' => 0.044],
        'ports' => $sdiRouter16Ports,
        'specs' => [
            'Brand' => 'Generic',
            'Model' => '16x16 SDI Video Router Profile',
            'Equipment Status' => 'Generic planning profile',
            'Dimensions' => 'Estimated envelope for layout planning; measure actual equipment',
            'Total Connectors' => count($sdiRouter16Ports) . ' connectors (total includes power)',
            'Rack Units' => '1U',
            'Data status' => 'Generic planning profile; adjust to actual hardware',
        ],
        'ownerId' => null,
    ];

    // 2.9 Multi-input Capture Interface — 10 connectors
    $captureMultiPorts = array_merge(
        $makePorts(4, 'hdmi-in', 'HDMI IN', 'HDMI', 'in', 'video', 'sink'),
        $makePorts(4, 'sdi-in', 'SDI Video IN', 'BNC', 'in', 'video', 'sink'),
        [$port('usb-c-out', 'USB-C Capture OUT to Host', 'USB-C', 'bidirectional', 'data', 'device')],
        [$port('power-in', 'DC Power IN', 'DC barrel', 'in', 'power', 'sink')]
    );
    $definitions[] = [
        'id' => 'planning-capture-multi',
        'name' => 'Multi-input Capture Interface',
        'brand' => 'Generic',
        'model' => 'Multi-input Capture Interface Profile',
        'category' => 'Capture & Streaming',
        'kind' => 'capture',
        'description' => 'Generic multi-input video capture interface planning profile with 4 HDMI and 4 SDI inputs. Configuration includes ' . count($captureMultiPorts) . ' total connectors (including power); adjust the ports and dimensions to your actual hardware.',
        'image' => 'assets/images/equipment/capture-multiport.webp',
        'verification' => 'unknown',
        'dimensions' => ['width' => 0.220, 'depth' => 0.140, 'height' => 0.040],
        'ports' => $captureMultiPorts,
        'specs' => [
            'Brand' => 'Generic',
            'Model' => 'Multi-input Capture Interface Profile',
            'Equipment Status' => 'Generic planning profile',
            'Dimensions' => 'Estimated envelope for layout planning; measure actual equipment',
            'Total Connectors' => count($captureMultiPorts) . ' connectors (total includes power)',
            'Data status' => 'Generic planning profile; adjust to actual hardware',
        ],
        'ownerId' => null,
    ];

    // 2.10 1×8 HDMI Distribution Amplifier — 10 connectors
    $hdmiDistributor8Ports = array_merge(
        [$port('hdmi-in-01', 'HDMI Source IN', 'HDMI', 'in', 'video', 'sink')],
        $makePorts(8, 'hdmi-out', 'HDMI OUT', 'HDMI', 'out', 'video', 'source'),
        [$port('power-in', 'DC Power IN', 'DC barrel', 'in', 'power', 'sink')]
    );
    $definitions[] = [
        'id' => 'planning-hdmi-distributor-8',
        'name' => '1×8 HDMI Distribution Amplifier',
        'brand' => 'Generic',
        'model' => '1x8 HDMI Distribution Amplifier Profile',
        'category' => 'Adapters & Converters',
        'kind' => 'splitter',
        'description' => 'Generic 1x8 HDMI distribution amplifier planning profile for splitting video to eight displays. Configuration includes ' . count($hdmiDistributor8Ports) . ' total connectors (including power); adjust the ports and dimensions to your actual hardware.',
        'image' => 'assets/images/equipment/hdmi-distributor.webp',
        'verification' => 'unknown',
        'dimensions' => ['width' => 0.240, 'depth' => 0.105, 'height' => 0.025],
        'ports' => $hdmiDistributor8Ports,
        'specs' => [
            'Brand' => 'Generic',
            'Model' => '1x8 HDMI Distribution Amplifier Profile',
            'Equipment Status' => 'Generic planning profile',
            'Dimensions' => 'Estimated envelope for layout planning; measure actual equipment',
            'Total Connectors' => count($hdmiDistributor8Ports) . ' connectors (total includes power)',
            'Data status' => 'Generic planning profile; adjust to actual hardware',
        ],
        'ownerId' => null,
    ];

    // 2.11 12-Outlet Managed Rack PDU — 14 connectors
    $rackPdu12Ports = array_merge(
        $makePorts(12, 'ac-out', 'AC Outlet', 'IEC C13/C14', 'out', 'power', 'source'),
        [$port('power-in', 'AC Mains IN', 'IEC C13/C14', 'in', 'power', 'sink')],
        [$port('ip-control-01', 'RJ45 Management Control', 'RJ45', 'bidirectional', 'control', null)]
    );
    $definitions[] = [
        'id' => 'planning-rack-pdu-12',
        'name' => '12-Outlet Managed Rack PDU',
        'brand' => 'Generic',
        'model' => '12-Outlet Managed Rack PDU Profile',
        'category' => 'Power & Protection',
        'kind' => 'power',
        'description' => 'Generic 12-outlet managed rack power distribution unit planning profile with network control. Configuration includes ' . count($rackPdu12Ports) . ' total connectors (including power); adjust the ports and dimensions to your actual hardware.',
        'image' => 'assets/images/equipment/rack-pdu.webp',
        'verification' => 'unknown',
        'dimensions' => ['width' => 0.483, 'depth' => 0.150, 'height' => 0.044],
        'ports' => $rackPdu12Ports,
        'specs' => [
            'Brand' => 'Generic',
            'Model' => '12-Outlet Managed Rack PDU Profile',
            'Equipment Status' => 'Generic planning profile',
            'Dimensions' => 'Estimated envelope for layout planning; measure actual equipment',
            'Total Connectors' => count($rackPdu12Ports) . ' connectors (total includes power)',
            'Rack Units' => '1U',
            'Data status' => 'Generic planning profile; adjust to actual hardware',
        ],
        'ownerId' => null,
    ];

    // 2.12 8-Input Rack Audio Interface — 22 connectors
    $audioInterface8Ports = array_merge(
        $makePorts(8, 'xlr-in', 'Analog XLR IN', 'XLR', 'in', 'audio', 'sink'),
        $makePorts(8, 'line-out', '6.35mm Line OUT', 'TRS 6.35mm', 'out', 'audio', 'source'),
        $makePorts(2, 'headphone-out', '6.35mm Headphone OUT', 'TRS 6.35mm', 'out', 'audio', 'source'),
        [$port('usb-c-audio', 'USB-C Audio Interface to Host', 'USB-C', 'bidirectional', 'data', 'device')],
        [$port('midi-in-01', 'MIDI DIN5 IN', 'MIDI DIN5', 'in', 'control', 'sink')],
        [$port('midi-out-01', 'MIDI DIN5 OUT', 'MIDI DIN5', 'out', 'control', 'source')],
        [$port('power-in', 'AC Power IN', 'IEC C13/C14', 'in', 'power', 'sink')]
    );
    $definitions[] = [
        'id' => 'planning-audio-interface-8',
        'name' => '8-Input Rack Audio Interface',
        'brand' => 'Generic',
        'model' => '8-Input Rack Audio Interface Profile',
        'category' => 'Audio',
        'kind' => 'adapter',
        'description' => 'Generic 8-input rackmount audio interface planning profile with analog I/O and MIDI DIN5 connectivity. Configuration includes ' . count($audioInterface8Ports) . ' total connectors (including power); adjust the ports and dimensions to your actual hardware.',
        'image' => 'assets/images/equipment/audio-interface-rack.webp',
        'verification' => 'unknown',
        'dimensions' => ['width' => 0.483, 'depth' => 0.260, 'height' => 0.044],
        'ports' => $audioInterface8Ports,
        'specs' => [
            'Brand' => 'Generic',
            'Model' => '8-Input Rack Audio Interface Profile',
            'Equipment Status' => 'Generic planning profile',
            'Dimensions' => 'Estimated envelope for layout planning; measure actual equipment',
            'Total Connectors' => count($audioInterface8Ports) . ' connectors (total includes power)',
            'Rack Units' => '1U',
            'Data status' => 'Generic planning profile; adjust to actual hardware',
        ],
        'ownerId' => null,
    ];

    return $definitions;
}
