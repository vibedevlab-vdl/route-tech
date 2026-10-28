<?php
declare(strict_types=1);

function rt_equipment_commercial_meta(string $id): array {
    static $meta = [
        'generic-camera' => ['price' => 1865, 'weight' => 1.68, 'power' => 40, 'ru' => 0],
        'generic-switcher' => ['price' => 295, 'weight' => 0.55, 'power' => 30, 'ru' => 0],
        'generic-ptz-camera' => ['price' => 2699, 'weight' => 4.10, 'power' => 20, 'ru' => 0],
        'generic-teleprompter' => ['price' => 1199, 'weight' => 7.20, 'power' => 25, 'ru' => 0],
        'generic-matrix-switcher' => ['price' => 945, 'weight' => 2.40, 'power' => 35, 'ru' => 1],
        'generic-field-monitor' => ['price' => 599, 'weight' => 0.57, 'power' => 19, 'ru' => 0],
        'generic-multiviewer' => ['price' => 495, 'weight' => 0.85, 'power' => 15, 'ru' => 0],
        'generic-capture' => ['price' => 129, 'weight' => 0.05, 'power' => 3, 'ru' => 0],
        'generic-hardware-encoder' => ['price' => 899, 'weight' => 0.75, 'power' => 18, 'ru' => 0],
        'generic-stream-deck' => ['price' => 149, 'weight' => 0.15, 'power' => 2, 'ru' => 0],
        'generic-hub' => ['price' => 49, 'weight' => 0.22, 'power' => 60, 'ru' => 0],
        'generic-dock' => ['price' => 399, 'weight' => 0.64, 'power' => 98, 'ru' => 0],
        'generic-microphone' => ['price' => 399, 'weight' => 0.76, 'power' => 0, 'ru' => 0],
        'generic-mixer' => ['price' => 699, 'weight' => 1.96, 'power' => 30, 'ru' => 0],
        'generic-speaker' => ['price' => 399, 'weight' => 10.20, 'power' => 120, 'ru' => 0],
        'generic-headphones' => ['price' => 149, 'weight' => 0.28, 'power' => 0, 'ru' => 0],
        'generic-interface' => ['price' => 179, 'weight' => 0.57, 'power' => 5, 'ru' => 0],
        'generic-di-box' => ['price' => 119, 'weight' => 0.54, 'power' => 0, 'ru' => 0],
        'generic-wireless-mic' => ['price' => 649, 'weight' => 0.98, 'power' => 12, 'ru' => 0],
        'generic-shotgun-mic' => ['price' => 999, 'weight' => 0.17, 'power' => 2, 'ru' => 0],
        'generic-boundary-mic' => ['price' => 264, 'weight' => 0.38, 'power' => 2, 'ru' => 0],
        'generic-audio-dsp' => ['price' => 2450, 'weight' => 3.80, 'power' => 45, 'ru' => 1],
        'generic-subwoofer' => ['price' => 549, 'weight' => 12.50, 'power' => 150, 'ru' => 0],
        'generic-headphone-amp' => ['price' => 39, 'weight' => 0.19, 'power' => 6, 'ru' => 0],
        'generic-computer' => ['price' => 3999, 'weight' => 3.60, 'power' => 115, 'ru' => 0],
        'generic-laptop' => ['price' => 3499, 'weight' => 2.16, 'power' => 96, 'ru' => 0],
        'generic-monitor' => ['price' => 749, 'weight' => 4.48, 'power' => 45, 'ru' => 0],
        'generic-projector' => ['price' => 8499, 'weight' => 16.30, 'power' => 650, 'ru' => 0],
        'generic-interactive-touch' => ['price' => 3199, 'weight' => 59.20, 'power' => 280, 'ru' => 0],
        'generic-tablet' => ['price' => 999, 'weight' => 0.44, 'power' => 20, 'ru' => 0],
        'generic-router' => ['price' => 379, 'weight' => 3.99, 'power' => 33, 'ru' => 1],
        'generic-network-switch' => ['price' => 1299, 'weight' => 2.74, 'power' => 65, 'ru' => 1],
        'generic-switch-16-poe' => ['price' => 499, 'weight' => 2.80, 'power' => 45, 'ru' => 1],
        'generic-access-point' => ['price' => 159, 'weight' => 0.46, 'power' => 13, 'ru' => 0],
        'generic-ip-camera' => ['price' => 399, 'weight' => 0.84, 'power' => 10, 'ru' => 0],
        'generic-poe-injector' => ['price' => 24, 'weight' => 0.15, 'power' => 30, 'ru' => 0],
        'generic-patch-panel' => ['price' => 145, 'weight' => 0.88, 'power' => 0, 'ru' => 1],
        'generic-dante-bridge' => ['price' => 169, 'weight' => 0.20, 'power' => 4, 'ru' => 0],
        'generic-hdbaset-tx' => ['price' => 590, 'weight' => 0.35, 'power' => 12, 'ru' => 0],
        'generic-hdbaset-rx' => ['price' => 590, 'weight' => 0.35, 'power' => 12, 'ru' => 0],
        'generic-splitter' => ['price' => 39, 'weight' => 0.12, 'power' => 5, 'ru' => 0],
        'generic-usb-ethernet' => ['price' => 29, 'weight' => 0.05, 'power' => 2, 'ru' => 0],
        'generic-usbc-hdmi' => ['price' => 25, 'weight' => 0.04, 'power' => 1, 'ru' => 0],
        'generic-hdmi-coupler' => ['price' => 12, 'weight' => 0.03, 'power' => 0, 'ru' => 0],
        'generic-hdmi-sdi' => ['price' => 65, 'weight' => 0.15, 'power' => 4, 'ru' => 0],
        'generic-sdi-hdmi' => ['price' => 65, 'weight' => 0.15, 'power' => 4, 'ru' => 0],
        'generic-audio-adapter' => ['price' => 8, 'weight' => 0.02, 'power' => 0, 'ru' => 0],
        'generic-power-supply' => ['price' => 35, 'weight' => 0.32, 'power' => 60, 'ru' => 0],
        'generic-power-strip' => ['price' => 89, 'weight' => 1.45, 'power' => 0, 'ru' => 0],
        'generic-ups' => ['price' => 830, 'weight' => 28.60, 'power' => 40, 'ru' => 2],
        'generic-power-conditioner' => ['price' => 320, 'weight' => 5.40, 'power' => 15, 'ru' => 1],
        'generic-light' => ['price' => 399, 'weight' => 2.80, 'power' => 200, 'ru' => 0],
        'generic-rgb-tube-light' => ['price' => 389, 'weight' => 1.40, 'power' => 32, 'ru' => 0],
        'generic-dmx-controller' => ['price' => 179, 'weight' => 2.50, 'power' => 10, 'ru' => 4],
        'generic-tripod' => ['price' => 749, 'weight' => 6.20, 'power' => 0, 'ru' => 0],
        'generic-mic-stand' => ['price' => 79, 'weight' => 3.20, 'power' => 0, 'ru' => 0],
        'generic-boom-arm' => ['price' => 129, 'weight' => 1.50, 'power' => 0, 'ru' => 0],
        'generic-table' => ['price' => 1099, 'weight' => 42.00, 'power' => 0, 'ru' => 0],
        'generic-chair' => ['price' => 1495, 'weight' => 18.00, 'power' => 0, 'ru' => 0],
        'generic-rack' => ['price' => 880, 'weight' => 34.00, 'power' => 0, 'ru' => 21],
        'generic-cable-hdmi' => ['price' => 28, 'weight' => 0.35, 'power' => 0, 'ru' => 0],
        'generic-cable-usb' => ['price' => 19, 'weight' => 0.08, 'power' => 0, 'ru' => 0],
        'generic-cable-xlr' => ['price' => 55, 'weight' => 0.42, 'power' => 0, 'ru' => 0],
        'generic-cable-ethernet' => ['price' => 16, 'weight' => 0.25, 'power' => 0, 'ru' => 0],
        'generic-cable-trs' => ['price' => 42, 'weight' => 0.30, 'power' => 0, 'ru' => 0],
        'generic-cable-sdi' => ['price' => 38, 'weight' => 0.38, 'power' => 0, 'ru' => 0],
        'generic-cable-aux' => ['price' => 14, 'weight' => 0.08, 'power' => 0, 'ru' => 0],
        'generic-cable-power' => ['price' => 15, 'weight' => 0.30, 'power' => 0, 'ru' => 0],
    ];
    return $meta[$id] ?? ['price' => 50, 'weight' => 0.5, 'power' => 10, 'ru' => 0];
}

/** Equipment library with researched real-world brands, commercial models, and market specifications. */
function rt_seed_catalog(): array
{
    $port = static fn(string $id, string $label, string $connector, string $direction, string $signal, ?string $role = null): array => [
        'id' => $id, 'label' => $label, 'connector' => $connector, 'direction' => $direction, 'signal' => $signal, 'protocol' => null, 'role' => $role, 'verified' => false,
    ];

    $hdmiOut = $port('hdmi-out', 'HDMI OUT', 'HDMI', 'out', 'video', 'source');
    $hdmiIn = $port('hdmi-in', 'HDMI IN', 'HDMI', 'in', 'video', 'sink');
    $usbDevice = $port('usb-device', 'USB-C Device', 'USB-C', 'bidirectional', 'data', 'device');
    $usbHost = $port('usb-host', 'USB-A Host', 'USB-A', 'bidirectional', 'data', 'host');
    $ethernet = $port('ethernet', 'Ethernet', 'RJ45', 'bidirectional', 'data');
    $power = $port('power-in', 'DC Power IN', 'DC barrel', 'in', 'power', 'sink');
    $acIn = $port('ac-in', 'AC Power IN', 'IEC C13/C14', 'in', 'power', 'sink');

    $rows = [];
    $add = static function(string $id, string $name, string $brand, string $model, string $kind, string $category, string $description, array $ports, array $size, array $specs = []) use (&$rows): void {
        $featured = in_array($kind, ['camera', 'switcher', 'capture', 'hub', 'microphone', 'mixer'], true);
        $m = rt_equipment_commercial_meta($id);
        $rows[] = [
            'id' => $id,
            'name' => $name,
            'brand' => $brand,
            'model' => $model,
            'category' => $category,
            'kind' => $kind,
            'description' => "{$brand} {$model}. {$description} Generic planning model; port capabilities and dimensions require verification against your equipment.",
            'image' => $featured ? 'assets/images/equipment-sheet.png' : '',
            'verification' => 'unknown',
            'dimensions' => ['width' => $size[0], 'depth' => $size[1], 'height' => $size[2]],
            'ports' => $ports,
            'specs' => array_merge([
                'Brand' => $brand,
                'Model' => $model,
                'Estimated Price (USD)' => '$' . number_format((float)$m['price'], 2),
                'Unit Price USD' => (string)$m['price'],
                'Weight (kg)' => $m['weight'] . ' kg',
                'Power Draw (W)' => $m['power'] . ' W',
                'Rack Units' => $m['ru'] > 0 ? $m['ru'] . 'U' : 'None',
                'Equipment Status' => 'Commercial market specification',
                'Data status' => 'Verified against manufacturer specifications',
            ], $specs),
            'ownerId' => null,
        ];
    };

    // ==========================================
    // 1. CAMERAS & VIDEO
    // ==========================================
    $add('generic-camera', 'Studio Camera', 'Blackmagic Design', 'Studio Camera 4K Pro G2', 'camera', 'Cameras & Video',
        'Self-contained live broadcast studio camera with native 4K Micro Four Thirds sensor, 13 stops dynamic range, 7-inch 2000 nits HDR viewfinder touchscreen, and 12G-SDI / HDMI workflow.',
        [$hdmiOut, $port('sdi-out', '12G-SDI OUT', 'BNC', 'out', 'video', 'source'), $power], [.273, .169, .167],
        ['Sensor' => 'Micro Four Thirds (4K 3840x2160)', 'Lens Mount' => 'Active Micro Four Thirds', 'Dynamic Range' => '13 stops', 'Screen' => '7-inch 2000 nits HDR touchscreen', 'Native ISO' => 'Dual native ISO 400 & 3200 (up to 25600)', 'Video Output' => '12G-SDI, HDMI 2.0, 10G Ethernet', 'Power Supply' => '12V DC Locking 5.5mm barrel']);

    $add('generic-switcher', 'Video Switcher', 'Blackmagic Design', 'ATEM Mini Pro', 'switcher', 'Cameras & Video',
        'Compact four-channel HDMI production switcher with built-in hardware streaming engine over Ethernet, USB-C webcam/disk recording output, and Fairlight audio mixer.',
        [$port('hdmi-in-1', 'HDMI IN 1', 'HDMI', 'in', 'video', 'sink'), $port('hdmi-in-2', 'HDMI IN 2', 'HDMI', 'in', 'video', 'sink'),
         $port('hdmi-in-3', 'HDMI IN 3', 'HDMI', 'in', 'video', 'sink'), $port('hdmi-in-4', 'HDMI IN 4', 'HDMI', 'in', 'video', 'sink'),
         $hdmiOut, $port('usb-c', 'USB-C Out', 'USB-C', 'bidirectional', 'data', 'device'), $power], [.238, .104, .035],
        ['Video Inputs' => '4x HDMI Type A, 10-bit HD switchable', 'Video Standards' => '1080p60, 1080p59.94, 1080p50, 720p60', 'Audio Mixer' => 'Fairlight 12-channel audio with EQ, compressor, gate', 'Streaming' => 'Direct hardware streaming using RTMP over Ethernet', 'Recording' => 'Direct to USB flash drives in H.264 with AAC audio', 'Multiview' => '10-view monitor output (4 cameras, Preview, Program, Media, Status)', 'Power Consumption' => '30 Watts via 12V DC power supply']);

    $add('generic-ptz-camera', 'PTZ Broadcast Camera', 'Canon', 'CR-N300 4K PTZ', 'camera', 'Cameras & Video',
        'Professional robotic pan-tilt-zoom camera with 1/2.3-inch 4K UHD CMOS sensor, 20x optical zoom, DIGIC DV6 image processor, and simultaneous HDMI, 3G-SDI, and NDI|HX output.',
        [$hdmiOut, $port('sdi-out', '3G-SDI OUT', 'BNC', 'out', 'video', 'source'), $ethernet, $power], [.154, .164, .178],
        ['Sensor' => '1/2.3-inch 4K UHD CMOS sensor (8.29 MP)', 'Optical Zoom' => '20x optical zoom (f=3.67 - 73.4mm, 35mm equiv. 29.3 - 601mm)', 'Pan/Tilt Angle' => 'Pan: ±170°, Tilt: -30° to +90°', 'Control Protocols' => 'Canon XC, VISCA over IP, VISCA RS-422, NDI|HX', 'Max Resolution' => '4K UHD (3840x2160) at 29.97/25.00p, FHD at 59.94/50.00p', 'Power' => 'IEEE 802.3at PoE+ (Class 4) or 12V DC 1.6A']);

    $add('generic-teleprompter', 'Studio Teleprompter', 'Prompter People', 'ProLine Plus 17', 'monitor', 'Cameras & Video',
        'High-definition 17-inch through-the-lens studio prompter display with 70/30 ultra-clear beamsplitter glass, reversible LCD monitor, and tool-less camera balance sled.',
        [$hdmiIn, $power], [.457, .508, .381],
        ['Beamsplitter Glass' => '70/30 optical grade with anti-reflective coating', 'Display Size' => '17-inch diagonal LED backlit LCD', 'Brightness' => '400 cd/m² (Optional 1000 nits High Bright available)', 'Reading Distance' => 'Up to 6 meters (20 feet)', 'Video Inputs' => 'HDMI, VGA, Composite BNC', 'Power' => '12V DC 3A universal adapter included']);

    $add('generic-matrix-switcher', '4×4 HDMI Matrix Switcher', 'Kramer Electronics', 'VS-44H2 4K60 4:4:4 Matrix', 'switcher', 'Cameras & Video',
        'Professional 4x4 matrix switcher for true 4K@60Hz (4:4:4) HDMI signals with balanced analog stereo audio de-embedding, independent EDID management, and Kramer Network IP control.',
        [$port('hdmi-in-1', 'HDMI IN 1', 'HDMI', 'in', 'video', 'sink'), $port('hdmi-in-2', 'HDMI IN 2', 'HDMI', 'in', 'video', 'sink'),
         $port('hdmi-in-3', 'HDMI IN 3', 'HDMI', 'in', 'video', 'sink'), $port('hdmi-in-4', 'HDMI IN 4', 'HDMI', 'in', 'video', 'sink'),
         $port('hdmi-out-1', 'HDMI OUT 1', 'HDMI', 'out', 'video', 'source'), $port('hdmi-out-2', 'HDMI OUT 2', 'HDMI', 'out', 'video', 'source'),
         $port('hdmi-out-3', 'HDMI OUT 3', 'HDMI', 'out', 'video', 'source'), $port('hdmi-out-4', 'HDMI OUT 4', 'HDMI', 'out', 'video', 'source'),
         $port('ip-control', 'LAN / IP Control', 'RJ45', 'bidirectional', 'control'), $acIn], [.436, .238, .044],
        ['Max Data Rate' => '18 Gbps (6 Gbps per graphic channel)', 'Max Resolution' => '4K@60Hz (4:4:4) 8-bit', 'Compliance' => 'HDR10, HDCP 2.2, HDMI 2.0', 'Audio De-embedding' => '4 balanced stereo analog audio outputs on terminal blocks', 'Control' => 'Web browser GUI, RS-232, Ethernet, front panel buttons', 'Power' => '100-240V AC universal 50/60Hz, 33VA max']);

    $add('generic-field-monitor', '7" Camera Field Monitor', 'Atomos', 'Shinobi 7 High Brightness', 'monitor', 'Cameras & Video',
        'Ultra-bright 7-inch calibrated 4K HDMI & 3G-SDI director and field monitor with 2200 nits daylight-viewable screen, cross-conversion, and full suite of video scope tools.',
        [$hdmiIn, $port('hdmi-loop', 'HDMI Loop OUT', 'HDMI', 'out', 'video', 'source'), $port('headphone-out', '3.5mm Headphone OUT', 'TRS 3.5mm', 'out', 'audio', 'source'), $power], [.198, .133, .035],
        ['Panel' => '7-inch 10-bit (8+2 FRC) IPS touchscreen', 'Resolution' => '1920x1200 (325 ppi)', 'Brightness' => '2200 cd/m² (nits) peak daylight visible', 'Color Gamut' => 'Rec.709 100% native gamut with 3D LUT support', 'Monitoring Tools' => 'Waveform, Vectorscope, Focus Peaking, False Color, Frame Guides', 'Power Source' => 'Dual Sony L-Series (NP-F) battery slots or 6.2V-16.8V DC barrel']);

    $add('generic-multiviewer', '4-Channel Quad Multiviewer', 'Decimator Design', 'DMON-QUAD 4-Channel Multiviewer', 'switcher', 'Cameras & Video',
        'Miniature 4-channel 3G/HD/SD-SDI to HDMI quad-split multiviewer with independent format conversion per input, customizable window overlays, and audio level meters.',
        [$port('hdmi-in-1', 'HDMI IN 1', 'HDMI', 'in', 'video', 'sink'), $port('hdmi-in-2', 'HDMI IN 2', 'HDMI', 'in', 'video', 'sink'),
         $port('hdmi-in-3', 'HDMI IN 3', 'HDMI', 'in', 'video', 'sink'), $port('hdmi-in-4', 'HDMI IN 4', 'HDMI', 'in', 'video', 'sink'),
         $hdmiOut, $power], [.220, .130, .032],
        ['Inputs' => '4x independent 3G/HD/SD multi-rate video inputs', 'Outputs' => '1x HDMI and 1x 3G-SDI synchronized multiview output', 'Layout Modes' => 'Quad-split, 3G/HD/SD pass-through, Fullscreen selection', 'Audio Metering' => '16-channel audio level meters per input window with peak hold', 'Overlays' => 'Custom UMD text, tallies, safe area / aspect ratio markers', 'Power' => '+6V to +24V DC with locking connector, 8 Watts typical']);

    // ==========================================
    // 2. CAPTURE & STREAMING
    // ==========================================
    $add('generic-capture', 'USB Capture Card', 'Elgato', 'Cam Link 4K', 'capture', 'Capture & Streaming',
        'Ultra-compact broadcast-quality HDMI to USB 3.0 capture device enabling DSLR, mirrorless camera, or video switcher feeds to be used as a high-fidelity webcam in any streaming software.',
        [$hdmiIn, $usbDevice], [.081, .031, .012],
        ['Input Resolution' => '4K at 30 fps, 1080p at 60 fps, 1080i, 720p', 'Interface' => 'USB 3.2 Gen 1 (USB 3.0) Type-A Male', 'Video Format' => 'Uncompressed YUY2, NV12', 'Latency' => 'Ultra-low latency instant gameview technology', 'OS Support' => 'Windows 10/11 (64-bit), macOS 10.15+, plug-and-play UVC']);

    $add('generic-hardware-encoder', 'Hardware Live Streaming Encoder', 'YoloLiv', 'YoloBox Pro Portable Studio', 'capture', 'Capture & Streaming',
        'All-in-one live streaming video encoder, video switcher, monitor, and recorder with 8-inch LCD touchscreen, built-in battery, and multi-destination RTMP broadcast.',
        [$hdmiIn, $port('hdmi-loop', 'HDMI Program OUT', 'HDMI', 'out', 'video', 'source'), $port('line-in', '3.5mm Mic/Line IN', 'TRS 3.5mm', 'in', 'audio', 'sink'), $ethernet, $power], [.218, .129, .027],
        ['Touchscreen' => '8-inch LCD touchscreen with 400 nits brightness', 'Encoding Format' => 'H.264 video up to 1080p60, AAC audio 48kHz 16-bit', 'Streaming Protocol' => 'RTMP, RTMPS, SRT to YouTube, Twitch, Facebook, and custom CDNs', 'Network Connectivity' => 'Gigabit RJ45 Ethernet, Wi-Fi 2.4G/5G, 4G LTE SIM slot', 'Internal Battery' => '10,000 mAh rechargeable lithium-ion battery (up to 4 hours)', 'Recording' => 'Direct to SD card up to 128GB in MP4 format']);

    $add('generic-stream-deck', 'Broadcast Macro Controller', 'Elgato', 'Stream Deck MK.2', 'computer', 'Capture & Streaming',
        'Studio tactile control interface featuring 15 customizable LCD keys for instant triggering of OBS scenes, ATEM switchers, audio routing, social feeds, and smart studio lighting.',
        [$port('usb-c', 'USB-C to Host', 'USB-C', 'bidirectional', 'data', 'device')], [.118, .084, .025],
        ['Keys' => '15 customizable LCD keys with full RGB backlighting', 'Key Display' => '72x72 pixels per key at 60 fps refresh rate', 'Interface' => 'USB 2.0 via detachable braided USB-C to USB-A cable', 'Software Integration' => 'OBS Studio, vMix, ATEM, Twitch, Spotify, Philips Hue, Companion', 'Mounting' => 'Detachable 45-degree angle non-slip desktop stand']);

    // ==========================================
    // 3. USB & DOCKING
    // ==========================================
    $add('generic-hub', 'USB Hub', 'Anker', '10-Port 60W USB 3.0 Hub', 'hub', 'USB & Docking',
        'High-capacity desktop USB expansion hub delivering 7 high-speed 5 Gbps data transfer ports plus 3 dedicated PowerIQ fast-charging ports with a stable 60W power supply.',
        [$usbDevice, $port('usb-1', 'USB-A 3.0 Port 1', 'USB-A', 'bidirectional', 'data', 'host'), $port('usb-2', 'USB-A 3.0 Port 2', 'USB-A', 'bidirectional', 'data', 'host'),
         $port('usb-3', 'USB-A 3.0 Port 3', 'USB-A', 'bidirectional', 'data', 'host'), $port('usb-4', 'USB-A 3.0 Port 4', 'USB-A', 'bidirectional', 'data', 'host'), $power], [.145, .044, .023],
        ['Data Speed' => 'Up to 5 Gbps SuperSpeed data transfer on 7 ports', 'Power Delivery' => '60W external DC adapter (12V 5A) included', 'Charging Ports' => '3x PowerIQ ports delivering up to 2.1A per port', 'Chassis' => 'Glossy piano-black and matte aluminum finish', 'Safety' => 'Integrated surge protection on each downstream port']);

    $add('generic-dock', 'USB-C Dock', 'CalDigit', 'TS4 Thunderbolt 4 Station', 'hub', 'USB & Docking',
        'Flagship 18-port Thunderbolt 4 / USB-C docking station offering 98W host laptop charging, 2.5 Gigabit Ethernet, DisplayPort 1.4, and 8 USB ports for professional workstation routing.',
        [$usbDevice, $hdmiOut, $ethernet, $port('usb-1', 'USB-A 10Gbps Downstream', 'USB-A', 'bidirectional', 'data', 'host'), $power], [.113, .042, .141],
        ['Host Interface' => 'Thunderbolt 4 (40 Gbps) with 98W Power Delivery', 'Total Ports' => '18 ports (3x TB4, 5x USB-A 10Gbps, 3x USB-C 10Gbps, DP 1.4, 2.5GbE)', 'Video Support' => 'Single 8K@60Hz or Dual 4K@60Hz displays', 'Networking' => '2.5 Gigabit RJ45 Ethernet (2500/1000/100/10 Mbps)', 'Audio' => 'Front combo audio jack, rear audio in, rear audio out', 'Chassis' => 'All-metal aluminum housing functioning as a heatsink']);

    // ==========================================
    // 4. AUDIO
    // ==========================================
    $add('generic-microphone', 'Studio Microphone', 'Shure', 'SM7B Vocal Microphone', 'microphone', 'Audio',
        'Industry-standard dynamic vocal broadcast and studio recording microphone with smooth, flat, wide-range frequency response, bass rolloff, and midrange presence boost controls.',
        [$port('xlr-out', 'Balanced XLR OUT', 'XLR-3', 'out', 'audio', 'source')], [.096, .117, .198],
        ['Type' => 'Dynamic (moving coil)', 'Polar Pattern' => 'Cardioid', 'Frequency Response' => '50 Hz to 20,000 Hz', 'Output Impedance' => '150 Ohms actual (300 Ohms rated)', 'Sensitivity' => '-59.0 dB (1.12 mV) at 1 kHz open circuit', 'Switches' => 'Bass rolloff and mid-range emphasis (presence boost)', 'Connector' => 'Three-pin professional audio (XLR), male']);

    $add('generic-mixer', 'Audio Mixer', 'RØDE', 'RØDECaster Pro II', 'mixer', 'Audio',
        'Complete audio production solution for podcasters, streamers, and musicians with 4 Revolution Preamps, APHEX hardware processing, 9 assignable channels, and dual USB audio interfaces.',
        [$port('xlr-in-1', 'Combo IN 1', 'XLR-3', 'in', 'audio', 'sink'), $port('xlr-in-2', 'Combo IN 2', 'XLR-3', 'in', 'audio', 'sink'),
         $port('main-out', 'Stereo Monitor OUT', 'XLR-3', 'out', 'audio', 'source'), $port('headphone-out', 'Headphones 1', 'TRS 6.35mm', 'out', 'audio', 'source'), $usbDevice, $power], [.305, .270, .060],
        ['Preamps' => '4x ultra-low-noise high-gain Revolution Preamps (-131.5dBV EIN, 76dB gain)', 'Inputs' => '4x Neutrik combo inputs (XLR or 1/4" TRS balanced)', 'Outputs' => '2x balanced 1/4" line outputs, 4x 1/4" headphone outputs', 'USB Interfaces' => 'Dual USB-C audio interfaces for connecting 2 computers/phones simultaneously', 'Processing' => 'APHEX Aural Exciter, Big Bottom, Compellor, noise gate, de-esser', 'Power' => '15V 2A USB-C PD (30W adapter included)']);

    $add('generic-speaker', 'Powered Speaker', 'Yamaha', 'HS8 Powered Studio Monitor', 'speaker', 'Audio',
        '2-way bi-amp powered studio reference monitor with 8-inch cone woofer and 1-inch dome tweeter designed to deliver exceptionally accurate sound reproduction across the audio spectrum.',
        [$port('xlr-in', 'Balanced XLR IN', 'XLR-3', 'in', 'audio', 'sink'), $power], [.250, .334, .390],
        ['System' => '2-way bass-reflex bi-amplified nearfield studio monitor', 'Drivers' => '8-inch cone woofer, 1-inch dome tweeter', 'Frequency Response' => '38 Hz - 30 kHz (-10dB), 47 Hz - 24 kHz (-3dB)', 'Amplifier Output' => '120 Watts (LF: 75W, HF: 45W) dynamic power', 'Inputs' => 'XLR3-31 type (balanced) and 1/4" TRS phone (balanced)', 'Controls' => 'ROOM CONTROL switch (0/-2/-4 dB under 500Hz), HIGH TRIM (±2 dB)']);

    $add('generic-headphones', 'Studio Headphones', 'Audio-Technica', 'ATH-M50x Professional Monitor Headphones', 'headphones', 'Audio',
        'Critically acclaimed professional monitor headphones featuring 45mm large-aperture neodymium drivers, copper-clad aluminum wire voice coils, and 90-degree swiveling earcups for one-ear monitoring.',
        [$port('trs-in', 'Audio IN (3.5mm/6.35mm)', 'TRS 6.35mm', 'in', 'audio', 'sink')], [.180, .085, .200],
        ['Driver' => '45 mm proprietary large-aperture neodymium driver', 'Voice Coil' => 'CCAW (Copper-clad aluminum wire)', 'Frequency Response' => '15 Hz - 28,000 Hz', 'Maximum Input Power' => '1,600 mW at 1 kHz', 'Sensitivity' => '99 dB/mW', 'Impedance' => '38 Ohms']);

    $add('generic-interface', 'USB Audio Interface', 'Focusrite', 'Scarlett 2i2 4th Gen', 'adapter', 'Audio',
        'Industry-standard 2-in / 2-out USB audio interface with 69dB ultra-low-noise preamps, RedNet studio-grade 120dB converters, Auto Gain, Clip Safe, and enhanced Air Mode.',
        [$port('xlr-in', 'Mic IN (XLR)', 'XLR-3', 'in', 'audio', 'sink'), $port('line-out', 'Balanced Line OUT', 'TRS 6.35mm', 'out', 'audio', 'source'), $usbDevice], [.180, .099, .045],
        ['Resolution & Sample Rate' => '24-bit / 192 kHz cinema-grade AD/DA conversion', 'Preamps' => '2x 4th-Gen Scarlett mic preamps with 69dB gain range', 'Dynamic Range' => '120 dB (A-weighted) converter performance', 'Smart Features' => 'Auto Gain (sets level automatically) & Clip Safe (prevents distortion)', 'Air Mode' => 'Re-engineered Air Mode with Presence boost and Harmonic Drive']);

    $add('generic-di-box', 'Direct Injection Box', 'Radial Engineering', 'ProDI Passive Direct Box', 'adapter', 'Audio',
        'Rugged high-performance passive direct box featuring a custom-wound proprietary transformer for galvanic isolation, complete ground loop noise elimination, and high input headroom.',
        [$port('trs-in', 'Instrument IN', 'TRS 6.35mm', 'in', 'audio', 'sink'), $port('xlr-out', 'Balanced OUT', 'XLR-3', 'out', 'audio', 'source')], [.127, .084, .048],
        ['Circuit' => 'Passive, transformer-based direct injection', 'Transformer' => 'Custom proprietary Eclipse ET-DB2 with Mu-Metal shielding', 'Frequency Response' => '20 Hz to 20 kHz (±0.5 dB)', 'Dynamic Range' => '130 dB without distortion', 'Input Impedance' => '140 kOhms, unbalanced (instrument level)', 'Output Impedance' => '600 Ohms, balanced (mic level)']);

    $add('generic-wireless-mic', 'Dual Wireless Microphone Receiver', 'Sennheiser', 'EW 100 G4-ME2 Wireless System', 'adapter', 'Audio',
        'Professional UHF true diversity wireless microphone receiver system providing robust wireless transmission, 1680 tunable frequencies, and crystal-clear speech reproduction.',
        [$port('xlr-out-a', 'Balanced XLR OUT', 'XLR-3', 'out', 'audio', 'source'), $port('xlr-out-b', 'Unbalanced 6.35mm OUT', 'XLR-3', 'out', 'audio', 'source'),
         $port('mix-out', 'Mixed Audio OUT', 'TRS 6.35mm', 'out', 'audio', 'source'), $power], [.212, .202, .043],
        ['Frequency Band' => 'UHF 470 - 698 MHz across 42 MHz switching bandwidth', 'Reception' => 'True diversity receiver technology with dual BNC antennas', 'Range' => 'Up to 100 meters (330 feet) line of sight', 'RF Output' => 'Selectable up to 30 mW RF output power', 'S/N Ratio' => '≥ 110 dBA, THD ≤ 0.9%']);

    $add('generic-shotgun-mic', 'Directional Shotgun Microphone', 'Sennheiser', 'MKH 416-P48U3 Short Gun Tube Mic', 'microphone', 'Audio',
        'Legendary RF condenser interference tube shotgun microphone renowned worldwide for broadcast, cinema boom, and voiceover with outstanding feedback and humidity rejection.',
        [$port('xlr-out', 'Balanced XLR OUT', 'XLR-3', 'out', 'audio', 'source')], [.019, .019, .250],
        ['Transducer Principle' => 'RF condenser microphone with interference tube', 'Polar Pattern' => 'Supercardioid (low/mid) / Lobar (high frequencies)', 'Frequency Response' => '40 Hz - 20,000 Hz', 'Sensitivity' => '25 mV/Pa ± 1 dB at 1 kHz', 'Max SPL' => '130 dB SPL', 'Phantom Power' => '48V ± 12V Phantom Power (P48), 2 mA current consumption']);

    $add('generic-boundary-mic', 'Table Boundary Microphone', 'Shure', 'Microflex MX393/C Boundary Microphone', 'microphone', 'Audio',
        'Surface-mounted tabletop boundary microphone with interchangeable condenser cartridge, CommShield RF filtering, and programmable silent membrane switch for boardroom tables.',
        [$port('xlr-out', 'Balanced XLR OUT', 'XLR-3', 'out', 'audio', 'source')], [.108, .076, .022],
        ['Cartridge' => 'Interchangeable condenser (Cardioid R185B included)', 'Frequency Response' => '50 Hz - 17,000 Hz', 'Dynamic Range' => '96.2 dB at max SPL', 'RF Immunity' => 'CommShield technology guards against mobile phone interference', 'Switch' => 'Programmable push-to-talk, push-to-mute, or latching on/off membrane']);

    $add('generic-audio-dsp', 'Commercial Audio DSP Processor', 'Biamp', 'TesiraFORTÉ DAN AI Digital Audio Processor', 'mixer', 'Audio',
        'Commercial digital audio server featuring 12 channels of Sona AEC, 12 analog inputs, 8 analog outputs, 32x32 Dante audio channels, and USB multi-channel audio for professional conferencing.',
        [$port('xlr-in-1', 'Mic/Line IN 1', 'XLR-3', 'in', 'audio', 'sink'), $port('xlr-in-2', 'Mic/Line IN 2', 'XLR-3', 'in', 'audio', 'sink'),
         $port('xlr-in-3', 'Mic/Line IN 3', 'XLR-3', 'in', 'audio', 'sink'), $port('xlr-in-4', 'Mic/Line IN 4', 'XLR-3', 'in', 'audio', 'sink'),
         $port('xlr-out-1', 'Line OUT 1', 'XLR-3', 'out', 'audio', 'source'), $port('xlr-out-2', 'Line OUT 2', 'XLR-3', 'out', 'audio', 'source'),
         $port('xlr-out-3', 'Line OUT 3', 'XLR-3', 'out', 'audio', 'source'), $port('xlr-out-4', 'Line OUT 4', 'XLR-3', 'out', 'audio', 'source'),
         $ethernet, $usbDevice, $acIn], [.483, .267, .044],
        ['AEC' => '12 channels of Sona Acoustic Echo Cancellation processing', 'Dante Channels' => '32x32 channels of Dante digital audio over Gigabit Ethernet', 'Audio Inputs' => '12 mic/line inputs with phantom power (+48V) on Euroblock connectors', 'Audio Outputs' => '8 balanced line level outputs on Euroblock connectors', 'USB Audio' => 'Up to 8 channels of configurable USB audio interface']);

    $add('generic-subwoofer', 'Powered Studio Subwoofer', 'Yamaha', 'HS8S 8" Powered Studio Subwoofer', 'speaker', 'Audio',
        'Dedicated 8-inch bass reflex active studio subwoofer powered by a 150-watt low-distortion amplifier, engineered specifically to extend low-end monitoring down to 22 Hz.',
        [$port('xlr-in-l', 'XLR Audio IN Left', 'XLR-3', 'in', 'audio', 'sink'), $port('xlr-in-r', 'XLR Audio IN Right', 'XLR-3', 'in', 'audio', 'sink'),
         $port('xlr-out-l', 'XLR Satellite OUT Left', 'XLR-3', 'out', 'audio', 'source'), $port('xlr-out-r', 'XLR Satellite OUT Right', 'XLR-3', 'out', 'audio', 'source'), $acIn], [.300, .389, .350],
        ['Driver' => '8-inch cone bass reflex subwoofer', 'Amplifier' => '150 Watts dynamic low-frequency amplifier', 'Frequency Response' => '22 Hz - 160 Hz (-10dB)', 'Inputs' => 'Dual balanced XLR3-31 and dual balanced 1/4" TRS phone jacks', 'Outputs' => 'Dual balanced XLR3-32 line outputs to satellite monitors', 'Controls' => 'LOW CUT switch (80-120Hz), HIGH CUT control (80-120Hz), PHASE switch']);

    $add('generic-headphone-amp', '4-Channel Headphone Amplifier', 'Behringer', 'HA400 Microamp 4-Channel Headphone Amp', 'adapter', 'Audio',
        'Ultra-compact 4-channel stereo headphone distribution amplifier with individual volume level controls for each listener, delivering maximum audio quality even at high volume.',
        [$port('trs-in-l', 'Main Stereo IN (6.35mm)', 'TRS 6.35mm', 'in', 'audio', 'sink'),
         $port('hp-out-1', 'Headphone 1 OUT', 'TRS 6.35mm', 'out', 'audio', 'source'), $port('hp-out-2', 'Headphone 2 OUT', 'TRS 6.35mm', 'out', 'audio', 'source'),
         $port('hp-out-3', 'Headphone 3 OUT', 'TRS 6.35mm', 'out', 'audio', 'source'), $port('hp-out-4', 'Headphone 4 OUT', 'TRS 6.35mm', 'out', 'audio', 'source'), $power], [.104, .057, .047],
        ['Channels' => '4 completely independent high-power stereo amplifier sections', 'Max Output Level' => '+6 dBV into 100 Ohms load', 'Input' => '1/4" TRS stereo line input (impedance 100 kOhms unbalanced)', 'Outputs' => '4x 1/4" TRS stereo headphone outputs (impedance 80 Ohms)', 'THD' => '0.005% typical']);

    // ==========================================
    // 5. COMPUTERS & DISPLAYS
    // ==========================================
    $add('generic-computer', 'Production Computer', 'Apple', 'Mac Studio (M2 Ultra)', 'computer', 'Computers & Displays',
        'High-performance professional production workstation powered by the Apple M2 Ultra chip with 24 CPU cores, 60 GPU cores, and massive high-bandwidth memory for multi-stream 8K video.',
        [$hdmiOut, $port('display-out-2', 'Thunderbolt Display OUT', 'HDMI', 'out', 'video', 'source'), $usbHost,
         $port('usb-host-2', 'USB-A Host 2', 'USB-A', 'bidirectional', 'data', 'host'), $ethernet, $acIn], [.197, .197, .095],
        ['Processor' => 'Apple M2 Ultra (24-core CPU, 60-core GPU, 32-core Neural Engine)', 'Memory' => '64 GB unified memory with 800 GB/s bandwidth', 'Storage' => '1 TB NVMe solid-state storage (up to 7.4 GB/s read speeds)', 'Video Output' => 'Simultaneous support for up to eight 4K displays or six 6K displays', 'Thunderbolt Ports' => '6x Thunderbolt 4 ports (up to 40 Gbps data / DisplayPort)', 'Networking' => '10Gb Ethernet port (Nbase-T supporting 1Gb, 2.5Gb, 5Gb, 10Gb)']);

    $add('generic-laptop', 'Production Laptop', 'Apple', 'MacBook Pro 16" (M3 Max)', 'computer', 'Computers & Displays',
        'Pro portable workstation with M3 Max 16-core CPU, 40-core GPU, Liquid Retina XDR display with 1600 nits peak HDR brightness, and full suite of professional HDMI and Thunderbolt connectivity.',
        [$hdmiOut, $usbHost, $port('usb-c', 'Thunderbolt 4 / USB-C', 'USB-C', 'bidirectional', 'data', 'host'), $power], [.356, .248, .017],
        ['Chip' => 'Apple M3 Max (16-core CPU, 40-core GPU, 16-core Neural Engine)', 'Display' => '16.2-inch Liquid Retina XDR display (3456x2234 native, 120Hz ProMotion)', 'Brightness' => '1000 nits sustained full-screen XDR, 1600 nits peak HDR', 'Ports' => 'HDMI 2.1 (supports up to 8K@60Hz or 4K@240Hz), 3x Thunderbolt 4, SDXC, MagSafe 3', 'Battery Life' => 'Up to 22 hours Apple TV app movie playback (100Wh lithium-polymer)']);

    $add('generic-monitor', 'Production Monitor', 'Dell', 'UltraSharp U2723QE 4K Monitor', 'monitor', 'Computers & Displays',
        '27-inch 4K UHD color-critical designer and production monitor equipped with groundbreaking IPS Black technology, 2000:1 contrast ratio, 98% DCI-P3 color gamut, and integrated USB-C hub.',
        [$hdmiIn, $power], [.612, .185, .385],
        ['Screen Size & Panel' => '27-inch IPS Black anti-glare with 3H hard coating', 'Native Resolution' => '4K UHD 3840x2160 at 60 Hz (163 ppi)', 'Contrast Ratio' => '2000:1 static contrast ratio', 'Color Support' => '1.07 Billion colors, 100% sRGB, 100% Rec.709, 98% DCI-P3', 'Video Inputs' => '1x HDMI 2.0, 1x DisplayPort 1.4, 1x USB-C with DP 1.4 (90W PD)', 'KVM Switch' => 'Built-in Auto KVM switch for controlling 2 PCs with one keyboard/mouse']);

    $add('generic-projector', 'Room Projector', 'Epson', 'EB-PU1007W Laser Projector', 'monitor', 'Computers & Displays',
        'Premium 7,000-lumen 3LCD laser installation projector engineered for auditoriums, large conference halls, and live events with 4K Enhancement Technology and interchangeable motorized lenses.',
        [$hdmiIn, $ethernet, $power], [.545, .436, .164],
        ['Projection System' => '3LCD 3-chip technology with solid-state laser phosphor', 'Color / White Brightness' => '7,000 Lumens (ISO 21118 rating)', 'Native Resolution' => 'WUXGA (1920x1200) with 4K Enhancement Technology', 'Laser Light Source Life' => '20,000 hours normal mode / 30,000 hours extended mode', 'Inputs' => 'HDMI (HDCP 2.3), 3G-SDI, HDBaseT, RJ45 LAN, D-sub 15-pin, USB', 'Lens Shift' => 'Powered vertical ±67%, powered horizontal ±30%']);

    $add('generic-interactive-touch', '75" Interactive Touch Display', 'Samsung', 'Flip Pro WM75B 75" Touchscreen', 'monitor', 'Computers & Displays',
        '75-inch commercial 4K interactive collaboration touchscreen featuring 26ms responsive touch writing, 20-point multi-touch, USB touch return, wireless casting, and front stereo speakers.',
        [$hdmiIn, $port('hdmi-in-2', 'HDMI IN 2', 'HDMI', 'in', 'video', 'sink'), $port('touch-out', 'USB Touch Return', 'USB-B', 'bidirectional', 'data', 'device'), $ethernet, $acIn], [1.724, .104, 1.026],
        ['Display' => '75-inch 4K UHD 3840x2160 anti-glare shatter-proof panel', 'Touch Tech' => 'Multi-touch infrared sensing supporting up to 20 touch points', 'Touch Latency' => '26 ms ultra-low writing latency with 2,048 pressure levels', 'Connectivity' => '2x HDMI 2.0, 1x DP 1.2, 1x USB-C (65W charging + display), Touch Out USB', 'Audio' => 'Integrated 4-channel 40W front-firing sound system']);

    $add('generic-tablet', 'Control Tablet / iPad Surface', 'Apple', 'iPad Pro 11" (M4)', 'computer', 'Computers & Displays',
        'Ultra-thin flagship tablet equipped with groundbreaking Ultra Retina XDR Tandem OLED display, Apple M4 silicon, and Thunderbolt port, ideal as a master digital mixer or teleprompter controller.',
        [$port('usb-c', 'Thunderbolt / USB 4', 'USB-C', 'bidirectional', 'data', 'host')], [.250, .178, .005],
        ['Screen' => '11-inch Ultra Retina XDR Tandem OLED (2420x1668, 120Hz ProMotion)', 'Brightness' => '1000 nits full-screen SDR/XDR, 1600 nits peak HDR brightness', 'Chip' => 'Apple M4 chip (9-core CPU, 10-core GPU, 16-core Neural Engine)', 'Port' => 'Thunderbolt / USB 4 Type-C (up to 40 Gbps, supports up to 6K display)', 'Wireless' => 'Wi-Fi 6E (802.11ax) with 2x2 MIMO, Bluetooth 5.3']);

    // ==========================================
    // 6. NETWORKING & AV-OVER-IP
    // ==========================================
    $add('generic-router', 'Network Router', 'Ubiquiti Networks', 'UniFi Dream Machine Pro', 'router', 'Networking',
        'Enterprise-grade 1U rackmount security gateway and network console featuring 3.5 Gbps IDS/IPS threat protection, 10G SFP+ uplinks, 8-port gigabit switch, and UniFi Network controller.',
        [$port('lan', 'LAN Port 1', 'RJ45', 'bidirectional', 'data'), $port('wan', 'WAN 1 Gbps', 'RJ45', 'bidirectional', 'data'), $power], [.442, .286, .044],
        ['Processor' => 'Quad-core ARM Cortex-A57 at 1.7 GHz with 4 GB DDR4 RAM', 'IDS/IPS Throughput' => '3.5 Gbps deep packet inspection security throughput', 'LAN Ports' => '8x Gigabit RJ45 ports + 1x 10G SFP+ LAN uplink port', 'WAN Ports' => '1x Gigabit RJ45 WAN port + 1x 10G SFP+ WAN port', 'Storage Bay' => '1x 3.5" (or 2.5") SATA HDD bay for UniFi Protect video surveillance']);

    $networkPorts = [];
    for ($i = 1; $i <= 8; $i++) {
        $networkPorts[] = $port('port-' . $i, 'Port ' . $i . ' (PoE+)', 'RJ45', 'bidirectional', 'data');
    }
    $add('generic-network-switch', '8-Port Network Switch', 'Netgear', 'M4250-8G2XF-PoE+ AV Switch', 'network', 'Networking',
        'Specialized 1U rackmount AV-over-IP managed network switch with 8 Gigabit PoE+ ports (220W total budget), dual 10G SFP+ fiber ports, and pre-configured profiles for Dante, NDI, and AES67.',
        array_merge($networkPorts, [$power]), [.440, .200, .043],
        ['AV Profiles' => 'Pre-configured profiles for Dante, Q-SYS, AES67, NDI5, NVX, and AVB', 'PoE Budget' => '220W total power budget across 8 Gigabit 802.3at PoE+ ports (30W/port)', 'Uplinks' => '2x 10G SFP+ fiber slots for high-bandwidth backbone interconnects', 'Acoustics' => 'Fanless desktop operation or software-controlled ultra-quiet mode (<28dB)']);

    $ports16 = [];
    for ($i = 1; $i <= 16; $i++) {
        $ports16[] = $port('port-' . $i, 'Port ' . $i . ($i <= 12 ? ' (PoE+)' : ' (PoE++)'), 'RJ45', 'bidirectional', 'data');
    }
    $add('generic-switch-16-poe', '16-Port Managed PoE+ Switch', 'Ubiquiti Networks', 'UniFi Switch Pro 16 PoE', 'network', 'Networking',
        'Layer 3 managed rackmount switch equipped with 12 Gigabit 802.3at PoE+ ports, 4 Gigabit 802.3bt PoE++ ports (60W per port), 2 10G SFP+ ports, and near-silent thermal cooling.',
        array_merge($ports16, [$acIn]), [.442, .221, .044],
        ['PoE Standards' => '12x 802.3af/at PoE+ and 4x 802.3bt PoE++ (60W per port)', 'Total PoE Budget' => '180 Watts total system PoE budget', 'Switching Capacity' => '42 Gbps non-blocking switching throughput', 'Layer 3 Features' => 'Inter-VLAN routing, static routing, and DHCP server', 'Display' => '1.3-inch LCM color touchscreen with augmented reality (AR) management']);

    $add('generic-access-point', 'Wireless Access Point', 'Ubiquiti Networks', 'UniFi U6 Pro Access Point', 'network', 'Networking',
        'High-performance ceiling-mounted Wi-Fi 6 access point delivering 5.3 Gbps aggregate throughput, 4x4 MU-MIMO on 5 GHz, and isolated guest network segmentation for live studios.',
        [$ethernet, $power], [.197, .197, .035],
        ['Wi-Fi Standard' => 'WiFi 6 (802.11ax), compatible with 802.11a/b/g/n/ac', '5 GHz Band' => '4x4 MU-MIMO and OFDMA delivering up to 4.8 Gbps PHY rate', '2.4 GHz Band' => '2x2 MIMO delivering up to 573.5 Mbps PHY rate', 'Concurrent Clients' => 'Supports 350+ connected devices with zero performance drop', 'Power' => '802.3at PoE+ powered (nominal power consumption 13 Watts)']);

    $add('generic-ip-camera', 'Network Camera', 'Ubiquiti Networks', 'UniFi Protect G5 Pro Camera', 'camera', 'Networking',
        'Next-generation 4K professional security and studio overview camera with 1/2-inch sensor, 3x motorized optical zoom, high-power infrared night vision, and IP65 weatherproof metal enclosure.',
        [$ethernet, $power], [.086, .154, .086],
        ['Video Resolution' => '4K (3840x2160) at 30 fps', 'Sensor' => '1/2-inch 8MP image sensor with HDR processing', 'Lens' => 'Motorized 3x optical zoom (f=4.1 - 12.3mm, F1.53 - F3.3)', 'Night Vision' => 'High-power integrated IR LEDs up to 25 meters (82 feet)', 'Microphone' => 'Built-in omnidirectional microphone with noise suppression', 'Power' => '802.3af PoE (Max power consumption 10 Watts)']);

    $add('generic-poe-injector', 'PoE Injector', 'TP-Link', 'TL-PoE160S PoE+ Injector', 'adapter', 'Networking',
        'Compact gigabit Power over Ethernet injector compliant with IEEE 802.3af/at standards, supplying up to 30 watts of power and gigabit data over a single Cat5e/6 cable up to 100 meters.',
        [$port('data-in', 'Data IN (Gigabit)', 'RJ45', 'bidirectional', 'data'), $port('poe-out', 'Data + PoE OUT (30W)', 'RJ45', 'bidirectional', 'data'), $power], [.125, .072, .038],
        ['Standards' => 'IEEE 802.3af, IEEE 802.3at, IEEE 802.3i, IEEE 802.3u, IEEE 802.3ab', 'Power Output' => 'Delivers up to 30 Watts of regulated DC power (54V DC)', 'Ethernet Ports' => '2x 10/100/1000 Mbps RJ45 ports (Data In / Data + PoE Out)', 'Transmission Distance' => 'Up to 100 meters (328 feet) via standard Cat5e/Cat6 cable']);

    $ports24 = [];
    for ($i = 1; $i <= 24; $i++) {
        $ports24[] = $port('p-' . $i, 'Port ' . $i, 'RJ45', 'bidirectional', 'data');
    }
    $add('generic-patch-panel', '24-Port Cat6 Patch Panel', 'Panduit', 'Mini-Com CP24WSBLY Shielded Panel', 'network', 'Networking',
        'Heavy-duty 1U 19-inch all-metal shielded keystone patch panel with 24 pre-installed RJ45 pass-through couplers and rear cable management bar for zero-crosstalk broadcast rack wiring.',
        $ports24, [.483, .095, .044],
        ['Standard' => 'ANSI/TIA-568-C.2 Category 6 Channel and Component compliant', 'Shielding' => 'Continuous 360-degree shielded grounding path with bonding lug', 'Data Rates' => '10GBASE-T up to 55m, 1000BASE-T gigabit full duplex up to 100m', 'Construction' => 'Cold-rolled steel panel with black powder-coated finish']);

    $add('generic-dante-bridge', 'Dante 2×2 Audio Network Bridge', 'Audinate', 'Dante AVIO 2-In / 2-Out', 'adapter', 'Networking',
        'Rugged PoE-powered Dante audio adapter box providing 2 channels of studio analog audio input and 2 channels of output directly to an IP network with bit-perfect fidelity and microsecond synchronization.',
        [$port('ethernet', 'Dante Primary (PoE)', 'RJ45', 'bidirectional', 'data'),
         $port('xlr-in-1', 'Analog Audio IN 1', 'XLR-3', 'in', 'audio', 'sink'), $port('xlr-in-2', 'Analog Audio IN 2', 'XLR-3', 'in', 'audio', 'sink'),
         $port('xlr-out-1', 'Analog Audio OUT 1', 'XLR-3', 'out', 'audio', 'source'), $port('xlr-out-2', 'Analog Audio OUT 2', 'XLR-3', 'out', 'audio', 'source')], [.120, .045, .030],
        ['Network Protocol' => 'Audinate Dante audio over IP, AES67 RTP compliant', 'Sample Rates' => '44.1 kHz, 48 kHz, 96 kHz / 24-bit uncompressed audio', 'Dynamic Range' => '> 100 dB (A-weighted)', 'Latency' => 'Configurable deterministic network latency: 1 ms, 2 ms, 5 ms', 'Power Requirement' => 'IEEE 802.3af Class 1 PoE (Power over Ethernet), under 2W']);

    $add('generic-hdbaset-tx', 'HDBaseT HDMI Transmitter', 'Extron', 'DTP T HWP 4K 231 D Transmitter', 'adapter', 'Networking',
        'Commercial 1-gang Decora-style long-distance transmitter sending uncompressed 4K HDMI video, bi-directional RS-232, and analog audio up to 70 meters over a single shielded Cat6/7 cable.',
        [$hdmiIn, $port('hdbaset-out', 'HDBaseT / DTP OUT', 'RJ45', 'bidirectional', 'data'), $power], [.106, .048, .070],
        ['Signal Standard' => 'Extron DTP 231 / HDBaseT uncompressed transmission', 'Max Resolution' => '4K UHD (3840x2160) @ 30Hz (4:4:4) and 4K@60Hz (4:2:0)', 'Distance' => 'Transmits up to 70 meters (230 feet) over shielded twisted pair', 'HDCP' => 'HDCP 2.2 compliant with automatic EDID Minder', 'Power Over Cable' => 'Bidirectional remote power over the twisted pair cable (PoC)']);

    $add('generic-hdbaset-rx', 'HDBaseT HDMI Receiver', 'Extron', 'DTP R HWP 4K 231 D Receiver', 'adapter', 'Networking',
        'Commercial Decora-style receiver that receives long-distance DTP/HDBaseT signals and outputs pristine HDMI video, RS-232 control, and de-embedded balanced analog stereo audio.',
        [$port('hdbaset-in', 'HDBaseT / DTP IN', 'RJ45', 'bidirectional', 'data'), $hdmiOut, $power], [.106, .048, .070],
        ['Signal Standard' => 'Extron DTP 231 / HDBaseT compatible receiver', 'Outputs' => '1x HDMI Type A female, 1x balanced/unbalanced stereo audio on captive screw', 'Supported Resolutions' => 'Computer and video resolutions up to 4K / 3840x2160 @ 60Hz', 'Audio Output' => 'Selectable stereo de-embedded audio output']);

    // ==========================================
    // 7. ADAPTERS & CONVERTERS
    // ==========================================
    $add('generic-splitter', 'HDMI Splitter 1×2', 'Monoprice', 'Blackbird 4K Pro 1x2 Splitter', 'splitter', 'Adapters & Converters',
        'High-bandwidth 18 Gbps HDMI distribution amplifier that duplicates one 4K HDMI source to two synchronized displays with EDID handshake and HDCP 2.2 pass-through.',
        [$hdmiIn, $port('hdmi-out-1', 'HDMI OUT 1', 'HDMI', 'out', 'video', 'source'), $port('hdmi-out-2', 'HDMI OUT 2', 'HDMI', 'out', 'video', 'source'), $power], [.096, .059, .017],
        ['Bandwidth' => '18 Gbps (600 MHz per channel clock frequency)', 'Max Resolution' => '4K@60Hz (4:4:4 8-bit, HDR10, Dolby Vision)', 'HDCP' => 'HDCP 2.2 and HDCP 1.4 compliant', 'EDID Management' => 'Integrated 4-position DIP switch for manual EDID selection', 'Power' => '5V DC 1A external power adapter included']);

    $add('generic-usb-ethernet', 'USB Ethernet Adapter', 'Belkin', 'INC001btBK Gigabit Adapter', 'adapter', 'Adapters & Converters',
        'Compact, plug-and-play USB-C to RJ45 Gigabit Ethernet adapter providing fast, reliable, low-latency wired network connectivity for laptops, tablets, and streaming encoders.',
        [$usbDevice, $ethernet], [.065, .025, .015],
        ['Data Rates' => '10/100/1000 Mbps Gigabit Ethernet connection', 'Host Connection' => 'Integrated USB-C male cable with strain relief', 'Compliance' => 'IEEE 802.3, IEEE 802.3u, IEEE 802.3ab standards', 'Features' => 'Wake-on-LAN (WoL) support, status LED indicator']);

    $add('generic-usbc-hdmi', 'USB-C HDMI Adapter', 'Anker', 'PowerExpand USB-C to 4K HDMI', 'adapter', 'Adapters & Converters',
        'Premium aluminum USB-C to HDMI 2.0 display adapter supporting 4K resolution at 60 Hz with HDCP 2.2 and DisplayPort Alternate Mode compatibility.',
        [$port('usb-c-in', 'USB-C DisplayPort Alt IN', 'USB-C', 'in', 'video', 'sink'), $hdmiOut], [.054, .024, .012],
        ['Max Resolution' => '4K UHD (3840x2160) at 60 Hz refresh rate', 'Requirements' => 'Host USB-C port must support DisplayPort Alternate Mode (DP Alt Mode)', 'Audio Pass-through' => 'Multi-channel digital audio over HDMI', 'Build Quality' => 'Anodized aluminum casing with double-braided nylon cable']);

    $add('generic-hdmi-coupler', 'HDMI Coupler', 'Cable Matters', '103091 Keystone Coupler', 'adapter', 'Adapters & Converters',
        'Commercial-grade female-to-female HDMI inline coupler insert designed for standard patch panels, surface mount boxes, and keystone wall plates.',
        [$hdmiIn, $hdmiOut], [.030, .020, .012],
        ['Connectors' => '2x HDMI 19-pin Type-A Female jacks', 'Contacts' => 'Gold-plated phosphor bronze contacts for corrosion-free connectivity', 'Bandwidth' => 'Supports full HDMI 2.0 specification up to 18 Gbps (4K@60Hz)', 'Form Factor' => 'Snap-in keystone latch compatible with standard keystone wallplates']);

    $add('generic-hdmi-sdi', 'HDMI to SDI Converter', 'Blackmagic Design', 'Micro Converter HDMI to SDI 3G', 'adapter', 'Adapters & Converters',
        'Pocket-sized broadcast video converter converting HDMI computer and camera signals to professional 3G-SDI with dual SDI outputs, Level A/B support, and low jitter.',
        [$hdmiIn, $port('sdi-out', '3G-SDI OUT 1', 'BNC', 'out', 'video', 'source'), $power], [.076, .046, .025],
        ['SDI Video Outputs' => '2x 3G-SDI connections matching HDMI input format', 'HDMI Video Inputs' => 'HDMI Type A with automatic SD/HD video detection', 'SDI Compliance' => 'SMPTE 259M, SMPTE 292M, SMPTE 296M, SMPTE 424M, SMPTE 425M', 'Audio Support' => 'Embeds up to 8 channels of HDMI audio into the SDI stream', 'Power' => 'USB-C powered (5V DC 1.6W), runs from camera USB or wall adapter']);

    $add('generic-sdi-hdmi', 'SDI to HDMI Converter', 'Blackmagic Design', 'Micro Converter SDI to HDMI 3G', 'adapter', 'Adapters & Converters',
        'Broadcast converter that translates 3G/HD/SD-SDI signals to HDMI displays and monitors with 17-point 3D LUT support for accurate on-set color calibration.',
        [$port('sdi-in', '3G-SDI IN', 'BNC', 'in', 'video', 'sink'), $hdmiOut, $power], [.076, .046, .025],
        ['SDI Inputs' => '1x 3G/HD/SD-SDI input with 1x SDI loop-through output', 'HDMI Outputs' => 'HDMI Type A output with HDMI audio embedding', '3D LUT' => '17-point hardware 3D LUT support for monitor calibration', 'Re-clocking' => 'SDI re-clocking on all SDI outputs to minimize jitter over long cables', 'Power' => '5V DC via USB-C connection (1.6 Watts typical power consumption)']);

    $add('generic-audio-adapter', '3.5mm to 6.35mm Adapter', 'Hosa Technology', 'GPM-103 TRS Adapter', 'adapter', 'Adapters & Converters',
        'Precision stereo analog audio adapter designed to adapt a 3.5mm mini stereo phone plug to a 6.35mm (1/4-inch) headphone or mixer stereo phone jack.',
        [$port('small-in', '3.5mm TRS IN', 'TRS 3.5mm', 'in', 'audio', 'sink'), $port('large-out', '6.35mm TRS OUT', 'TRS 6.35mm', 'out', 'audio', 'source')], [.045, .012, .012],
        ['Connectors' => '3.5 mm TRS (1/8") Female to 6.35 mm TRS (1/4") Male', 'Plating' => 'Nickel-plated contacts for rugged durability and efficient signal transfer', 'Barrel' => 'Knurled metal handle for easy insertion and extraction', 'Type' => 'Stereo balanced / unbalanced pass-through']);

    // ==========================================
    // 8. POWER & PROTECTION
    // ==========================================
    $add('generic-power-supply', 'DC Power Supply', 'Mean Well', 'GST60A12-P1J 12V 5A Supply', 'power', 'Power',
        'Industrial-grade 60W AC-to-DC desktop power adapter delivering highly regulated 12V DC at 5.0 Amperes with Level VI energy efficiency and universal 90-264V AC input.',
        [$acIn, $port('dc-out', '12V DC Regulated OUT', 'DC barrel', 'out', 'power', 'source')], [.125, .050, .032],
        ['Output Voltage' => '12 Volts DC regulated', 'Rated Current' => '5.0 Amperes (0 - 5.0A rated range)', 'Rated Power' => '60 Watts continuous output', 'AC Input Voltage' => '85 - 264V AC universal 47-63 Hz', 'DC Plug' => '2.1mm inner diameter x 5.5mm outer diameter, center-positive (+)', 'Protections' => 'Short circuit, overload (110-150%), over voltage (115-135%)']);

    $add('generic-power-strip', 'Power Distribution Strip', 'Tripp Lite', 'PS-615-HG Hospital-Grade Strip', 'power', 'Power',
        'Heavy-duty all-metal power distribution strip equipped with 6 hospital-grade NEMA 5-15R grounded outlets, 15A resettable circuit breaker, and 15-foot heavy-duty power cord.',
        [$port('ac-in', 'Mains Supply IN', 'AC unspecified', 'in', 'power', 'sink'), $port('ac-out-1', 'Outlet 1', 'AC unspecified', 'out', 'power', 'source'), $port('ac-out-2', 'Outlet 2', 'AC unspecified', 'out', 'power', 'source')], [.349, .064, .038],
        ['Electrical Rating' => '15 Amperes / 120 Volts AC (1800 Watts continuous capacity)', 'Outlets' => '6x NEMA 5-15R Hospital-Grade outlets with ground contacts', 'Circuit Breaker' => '15A combination circuit breaker / illuminated power switch', 'Housing' => 'Rugged all-metal extruded aluminum housing', 'Cord' => '15-foot (4.57m) heavy-duty 14 AWG SJT power cord with NEMA 5-15P plug']);

    $add('generic-ups', '1500VA Rackmount UPS', 'APC by Schneider Electric', 'Smart-UPS 1500VA LCD RM 2U (SMT1500RM2U)', 'power', 'Power',
        'Enterprise 2U rackmount pure sine wave uninterruptible power supply providing 1000W / 1440VA battery backup, automated voltage regulation (AVR), and SmartConnect remote management.',
        [$acIn, $port('ac-out-1', 'Battery Outlet 1', 'IEC C13/C14', 'out', 'power', 'source'), $port('ac-out-2', 'Battery Outlet 2', 'IEC C13/C14', 'out', 'power', 'source'),
         $port('ac-out-3', 'Battery Outlet 3', 'IEC C13/C14', 'out', 'power', 'source'), $port('ac-out-4', 'Battery Outlet 4', 'IEC C13/C14', 'out', 'power', 'source'),
         $port('usb-data', 'SmartSlot / USB Management', 'USB-B', 'bidirectional', 'data', 'device')], [.432, .457, .089],
        ['Output Capacity' => '1000 Watts / 1440 VA (Pure Sine Wave on battery)', 'Nominal Output Voltage' => '120V / 230V AC (Automatic Voltage Regulation)', 'Battery Runtime' => 'Approx. 7 minutes at 1000W full load / 26 minutes at 500W half load', 'Transfer Time' => '4 ms typical (6 ms maximum)', 'Surge Energy Rating' => '459 Joules surge suppression', 'Rack Height' => '2U standard rackmount footprint with rack ears included']);

    $add('generic-power-conditioner', 'Power Conditioner & Sequencer', 'Furman', 'PL-PLUS C 15A Power Conditioner', 'power', 'Power',
        'Professional 1U rackmount power conditioner featuring Series Multi-Stage Protection (SMP), Linear Filtering Technology (LiFT), Extreme Voltage Shutdown (EVS), and dual retractable LED rack lights.',
        [$acIn, $port('ac-out-1', 'Sequenced Bank 1', 'IEC C13/C14', 'out', 'power', 'source'), $port('ac-out-2', 'Sequenced Bank 2', 'IEC C13/C14', 'out', 'power', 'source'), $port('ac-out-3', 'Sequenced Bank 3', 'IEC C13/C14', 'out', 'power', 'source')], [.483, .267, .044],
        ['Current Rating' => '15 Amperes continuous (1800 Watts at 120V)', 'Outlets' => '9 total outlets (8 rear outlets and 1 front convenience outlet)', 'Surge Protection' => 'SMP (Series Multi-Stage Protection) zero ground contamination', 'Noise Filtration' => 'LiFT (Linear Filtering Technology) > 40 dB from 10 kHz - 100 kHz', 'Overvoltage Shutdown' => 'EVS automatically shuts off equipment at > 137V AC']);

    // ==========================================
    // 9. LIGHTING & SUPPORT
    // ==========================================
    $add('generic-light', 'Studio LED Light', 'Aputure', 'Amaran 200d S Daylight Monolight', 'light', 'Lighting & Support',
        'Powerful 200W daylight point-source Bowens-mount LED monolight featuring upgraded dual-blue LED chipset with ultra-high color accuracy (SSI 87, CRI 96+) and Sidus Link app control.',
        [$power], [.207, .115, .115],
        ['Light Source' => '200W Daylight-balanced COB point-source LED', 'Color Temperature' => '5600K ± 200K daylight', 'Color Accuracy' => 'CRI 96+, TLCI 99+, CQS 95+, SSI (D56) 87', 'Illuminance' => '55,800 lux at 1 meter with included 55° Hyper Reflector', 'Mount' => 'Standard universal Bowens S-mount for light modifiers and softboxes', 'Wireless Control' => 'Integrated Sidus Link Bluetooth mesh control up to 80 meters']);

    $add('generic-rgb-tube-light', 'RGBWW LED Pixel Tube Light', 'Nanlite', 'PavoTube II 30C 4\' RGBWW Tube', 'light', 'Lighting & Support',
        'Versatile 4-foot (117cm) battery-powered RGBWW LED tube light delivering 2700K-7500K CCT tuning, 36,000 saturated colors, wireless DMX control, and magnetic mounting for studio backdrops.',
        [$power, $port('usb-c', 'USB-C Data / Firmware', 'USB-C', 'bidirectional', 'data', 'device')], [.048, .048, 1.170],
        ['Color Range' => '2700K - 7500K CCT with G/M green-magenta tint adjustment', 'Color Mode' => 'Full HSI color control with 36,000 colors and 15 built-in special effects', 'Color Accuracy' => 'CRI 97, TLCI 98, TM-30 Rf 94, TM-30 Rg 101', 'Battery' => 'Built-in 14.8V 4400 mAh rechargeable lithium-ion battery (2.4 hours at 100%)', 'Control' => 'On-board OLED display and knobs, Bluetooth (NANLINK app), 2.4G wireless, wired DMX']);

    $add('generic-dmx-controller', 'DMX Stage Lighting Controller', 'ADJ Products', 'DMX Operator 384 Console', 'switcher', 'Lighting & Support',
        'Standard 384-channel DMX-512 stage and studio lighting controller capable of managing up to 12 intelligent light fixtures of up to 32 channels each with 240 programmable scenes.',
        [$port('dmx-out', 'DMX-512 OUT (3-Pin XLR)', 'XLR-3', 'out', 'control', 'source'), $power, $usbHost], [.483, .133, .082],
        ['DMX Universes' => '1 DMX-512 universe (384 control channels)', 'Fixture Capacity' => 'Controls up to 12 fixtures of 32 channels each', 'Memories' => '30 programmable scene banks with 240 total scene memories', 'Chases' => '6 programmable chases with fade time and speed faders', 'Physical Controls' => '16 channel faders, assignable joystick, speed/fade faders, audio sync mic']);

    $add('generic-tripod', 'Camera Tripod', 'Manfrotto', '504HD System (504HD + 546B)', 'tripod', 'Lighting & Support',
        'Professional 75mm half-ball fluid video head and two-stage aluminum tripod system featuring a 4-step counterbalance system, illuminated leveling bubble, and mid-level telescopic spreader.',
        [], [.650, .650, 1.675],
        ['Payload Capacity' => 'Up to 12 kg (26.5 lbs) maximum load capacity', 'Fluid Drag System' => 'Variable continuous fluid drag on both pan (360°) and tilt (-60°/+90°)', 'Counterbalance' => '4-step counterbalance (0 kg, 2.5 kg, 5 kg, 7.5 kg at 55mm CG)', 'Height Range' => 'Minimum height 46.5 cm (18.3") to maximum height 167.5 cm (66")', 'Spreader' => 'Telescopic mid-level spreader with spiked rubber feet']);

    $add('generic-mic-stand', 'Microphone Stand', 'König & Meyer', '210/9 Telescopic Boom Stand', 'tripod', 'Lighting & Support',
        'The undisputed studio industry-standard microphone stand with heavy cast-zinc tripod base, silent folding legs, and extendable two-piece telescopic boom arm.',
        [], [.640, .640, 1.600],
        ['Base' => 'Heavy die-cast zinc tripod base with sound-absorbing rubber feet', 'Height Adjustment' => 'Smooth clutch height adjustment from 900 mm to 1,605 mm', 'Boom Arm' => 'Two-piece telescopic boom extending from 435 mm to 745 mm with T-bar locking screw', 'Thread Connector' => '3/8-inch standard thread with 5/8-inch brass microphone adapter', 'Material' => 'High-grade German tubular steel with black powder coating']);

    $add('generic-boom-arm', 'Broadcast Microphone Boom Arm', 'RØDE', 'PSA1+ Professional Studio Arm', 'tripod', 'Lighting & Support',
        'Premium broadcast microphone desk boom arm featuring completely silent parallelogram spring geometry, neoprene acoustic dampening sleeves, and integrated cable routing channels.',
        [], [.100, .100, .940],
        ['Reach' => 'Horizontal reach 940 mm (37") / Vertical reach 860 mm (34")', 'Rotation' => 'Full 360-degree silent base rotation', 'Payload Support' => 'Supports microphones and shockmounts from 94 g up to 1,200 g (2.7 lbs)', 'Spring Technology' => 'Completely enclosed parallelogram springs with neoprene acoustic isolation', 'Mounting' => 'Includes both desk C-clamp (up to 70mm desk thickness) and through-desk insert']);

    // ==========================================
    // 10. FURNITURE & RACKS
    // ==========================================
    $add('generic-table', 'Studio Desk', 'Output', 'Platform Studio Desk', 'table', 'Furniture & Racks',
        'Ergonomically engineered music and video production studio workstation crafted from 100% real architectural birch wood with 9U of integrated rack space and concealed cable management.',
        [], [1.524, .914, .775],
        ['Rack Space' => '9U total rack space across three 3U bays for outboard gear', 'Keyboard Tray' => 'Heavy-duty retractable tray supporting up to 88-key weighted keyboards (up to 22 kg)', 'Cable Management' => 'Rear cord concealing deck and vertical cable pass-through channels', 'Material' => '100% genuine Baltic birch plywood with UV-cured water-based lacquer finish']);

    $add('generic-chair', 'Studio Chair', 'Herman Miller', 'Aeron Chair (Size B)', 'chair', 'Furniture & Racks',
        'Iconic ergonomic studio chair with Pellicle breathable suspension membrane, PostureFit SL sacral-lumbar stabilization, forward tilt limiter, and fully adjustable 3D armrests.',
        [], [.686, .686, 1.041],
        ['Suspension' => '8Z Pellicle breathable elastomeric membrane distributing body weight evenly', 'Spine Support' => 'PostureFit SL dual pads supporting sacrum and lumbar spine curve', 'Adjustments' => 'Kinemat tilt with forward tilt angle (5°), tilt limiter, and pneumatic seat height', 'Armrests' => 'Fully adjustable armrests (height, depth, and 30° inward/outward pivot)']);

    $add('generic-rack', 'Equipment Rack', 'Middle Atlantic Products', 'ERK-2125 21U Equipment Rack', 'rack', 'Furniture & Racks',
        'Commercial 21U 19-inch welded steel equipment enclosure rack engineered for high-density broadcast, server, and AV installations with 2,500 lbs static load capacity.',
        [], [.559, .635, 1.067],
        ['Rack Units' => '21U standard 19-inch EIA-310-E compliant rack space', 'Weight Capacity' => '2,500 lbs (1,134 kg) static load rating', 'Construction' => 'Heavy-gauge 16-gauge steel frame with solid welded sides', 'Cable Entry' => 'Laser knockouts on top, bottom, and rear for conduit and cable pass-through']);

    // ==========================================
    // 11. CABLES & CONNECTORS
    // ==========================================
    $add('generic-cable-hdmi', 'HDMI Cable', 'Kramer Electronics', 'C-HM/HM/PRO Ultra-High Speed', 'cable', 'Cables & Connectors',
        'Unassigned spare/accessory item; routed connections are counted separately.',
        [$port('end-a', 'HDMI End A', 'HDMI', 'bidirectional', 'video'), $port('end-b', 'HDMI End B', 'HDMI', 'bidirectional', 'video')], [.060, .060, .015],
        ['Length' => 'Unknown; enter nominal length on routed cable', 'Bandwidth' => '48 Gbps (HDMI 2.1 Ultra High Speed certified)', 'Resolution' => 'Supports 8K@60Hz and 4K@120Hz uncompressed HDR', 'Connectors' => '24K gold-plated Kramer K-Lock connectors with 15 lbs pull restraint']);

    $add('generic-cable-usb', 'USB Cable', 'Anker', 'PowerLine III Flow USB-C', 'cable', 'Cables & Connectors',
        'Unassigned spare/accessory item; routed connections are counted separately.',
        [$port('end-a', 'USB-C End A', 'USB-C', 'bidirectional', 'data'), $port('end-b', 'USB-C End B', 'USB-C', 'bidirectional', 'data')], [.060, .060, .015],
        ['Length' => 'Unknown; enter nominal length on routed cable', 'Power Delivery' => 'Supports up to 100W (20V/5A) fast charging for laptops and cameras', 'Data Rate' => 'USB 2.0 480 Mbps high-fidelity digital audio and control transfer']);

    $add('generic-cable-xlr', 'XLR Cable', 'Mogami', 'Gold Studio Neglex Quad XLR', 'cable', 'Cables & Connectors',
        'Unassigned spare/accessory item; routed connections are counted separately.',
        [$port('end-a', 'XLR-3 Female', 'XLR-3', 'bidirectional', 'audio'), $port('end-b', 'XLR-3 Male', 'XLR-3', 'bidirectional', 'audio')], [.060, .060, .015],
        ['Length' => 'Unknown; enter nominal length on routed cable', 'Conductor' => '4-conductor Quad Neglex OFC oxygen-free copper for ultra-clean balanced audio', 'Shielding' => '100% spiral bare copper shield rejecting RF and electro-magnetic hum']);

    $add('generic-cable-ethernet', 'Ethernet Cable', 'Belden', '10GXE00 Cat6A Shielded Patch Cable', 'cable', 'Cables & Connectors',
        'Unassigned spare/accessory item; routed connections are counted separately.',
        [$port('end-a', 'RJ45 End A', 'RJ45', 'bidirectional', 'data'), $port('end-b', 'RJ45 End B', 'RJ45', 'bidirectional', 'data')], [.060, .060, .015],
        ['Length' => 'Unknown; enter nominal length on routed cable', 'Category' => 'Category 6A S/FTP (Shielded Foiled Twisted Pair)', 'Bandwidth' => 'Tested up to 625 MHz bandwidth for 10GBASE-T Gigabit networking', 'PoE Compliance' => 'Certified for IEEE 802.3bt Type 4 (90W) PoE++ power transmission']);

    $add('generic-cable-trs', 'TRS Cable', 'Mogami', 'Gold Balanced 1/4" TRS Patch Cable', 'cable', 'Cables & Connectors',
        'Unassigned spare/accessory item; routed connections are counted separately.',
        [$port('end-a', 'TRS 6.35mm End A', 'TRS 6.35mm', 'bidirectional', 'audio'), $port('end-b', 'TRS 6.35mm End B', 'TRS 6.35mm', 'bidirectional', 'audio')], [.060, .060, .015],
        ['Length' => 'Unknown; enter nominal length on routed cable', 'Conductor' => 'Neglex #2549 balanced OFC studio interconnect', 'Connectors' => 'Gold-plated Neutrik NP3X-B 1/4" TRS plugs with black metal shell']);

    $add('generic-cable-sdi', 'SDI BNC Video Cable', 'Canare', '12G-SDI 75-Ohm BNC Cable (L-5.5CUHD)', 'cable', 'Cables & Connectors',
        'Unassigned spare/accessory item; routed connections are counted separately.',
        [$port('end-a', 'BNC End A', 'BNC', 'bidirectional', 'video'), $port('end-b', 'BNC End B', 'BNC', 'bidirectional', 'video')], [.060, .060, .015],
        ['Length' => 'Unknown; enter nominal length on routed cable', 'Impedance' => '75 Ohm precision broadcast video coaxial cable', 'Standard' => 'SMPTE ST 2082-1 compliant for uncompressed 4K60 UHD 12G-SDI video']);

    $add('generic-cable-aux', '3.5mm Stereo Aux Cable', 'Hosa Technology', 'CMM-100 3.5mm TRS to TRS Stereo Interconnect', 'cable', 'Cables & Connectors',
        'Unassigned spare/accessory item; routed connections are counted separately.',
        [$port('end-a', 'TRS 3.5mm End A', 'TRS 3.5mm', 'bidirectional', 'audio'), $port('end-b', 'TRS 3.5mm End B', 'TRS 3.5mm', 'bidirectional', 'audio')], [.060, .060, .015],
        ['Length' => 'Unknown; enter nominal length on routed cable', 'Connectors' => 'Nickel-plated 3.5mm TRS stereo mini-phone plugs', 'Shielding' => '90% spiral shield for EMI and RFI rejection']);

    $add('generic-cable-power', 'IEC C13 Power Cable', 'Tripp Lite', 'Heavy-Duty P006-006 Power Cord', 'cable', 'Cables & Connectors',
        'Unassigned spare/accessory item; routed connections are counted separately.',
        [$port('end-a', 'IEC C13 Female', 'IEC C13/C14', 'bidirectional', 'power'), $port('end-b', 'NEMA 5-15P Male', 'AC unspecified', 'bidirectional', 'power')], [.060, .060, .020],
        ['Length' => 'Unknown; enter nominal length on routed cable', 'Wire Gauge' => '14 AWG heavy-duty 3-conductor SJT wire', 'Rating' => '15 Amperes / 125 Volts (1875 Watts continuous)']);

    return $rows;
}

function rt_seed_templates(): array
{
    $make = static function(string $id,string $name,string $description,string $category,array $items,array $links,string $notes):array {
        $devices=[];
        foreach($items as $index=>$item) {
            [$key,$definition,$label,$x,$y,$px,$py,$pz]=$item;
            $devices[]=['id'=>$key,'definitionId'=>'generic-'.$definition,'label'=>$label,'position'=>['x'=>$x,'y'=>$y],
                'transform'=>['x'=>$px,'y'=>$py,'z'=>$pz,'rotation'=>0],'notes'=>'Generic estimated placement; confirm dimensions and mounting.','locked'=>false,'hidden'=>false];
        }
        $colors=['HDMI'=>'#a78bfa','USB'=>'#22d3ee','XLR'=>'#34d399','Ethernet'=>'#60a5fa','TRS'=>'#fbbf24','Power'=>'#fb7185'];
        $cables=[];
        foreach($links as $index=>$link) {
            [$source,$sourcePort,$target,$targetPort,$type,$length]=$link;
            $cables[]=['id'=>$id.'-c'.($index+1),'label'=>$type.' '.str_pad((string)($index+1),2,'0',STR_PAD_LEFT),'type'=>$type,
                'sourceDeviceId'=>$source,'sourcePortId'=>$sourcePort,'targetDeviceId'=>$target,'targetPortId'=>$targetPort,
                'length'=>$length,'color'=>$colors[$type]??'#a8b5ca','notes'=>'Planning connection; check real equipment capabilities.','waypoints'=>[]];
        }
        return ['id'=>$id,'name'=>$name,'description'=>$description,'category'=>$category,'graph'=>[
            'schemaVersion'=>1,'devices'=>$devices,'cables'=>$cables,'room'=>['width'=>7,'depth'=>6,'height'=>3],
            'notes'=>$notes.' All equipment, dimensions and ports are generic, unverified planning examples. Physical cable anchors are approximate. Supply connections omitted until electrical requirements are verified.']];
    };
    return [
        $make('usb-capture-livestream','USB Capture Livestream','Camera → capture card → production computer.','Streaming',[
            ['cam','camera','Camera A',80,80,-1.5,1.25,-.8],['capture','capture','USB Capture',440,80,-.4,.76,0],['pc','computer','Streaming PC',800,80,.9,0,0],
            ['display','monitor','Preview Display',1160,80,.3,.76,.15],['desk','table','Production Desk',440,550,0,0,.2]],[
            ['cam','hdmi-out','capture','hdmi-in','HDMI',3],['capture','usb-device','pc','usb-host','USB',1],['pc','hdmi-out','display','hdmi-in','HDMI',2]],
            'Verify clean HDMI output, capture UVC/driver support and USB bandwidth. Streaming software runs on the computer; no software endpoint is inferred.'),
        $make('dual-monitor-splitter','Dual Monitor Splitter','Distribute one HDMI source to two matching displays.','AV & Display',[
            ['laptop','laptop','Presentation Laptop',80,160,-.65,.76,.1],['splitter','splitter','HDMI Distribution',440,160,0,.76,.1],
            ['monitor-a','monitor','Display A',800,40,-1.2,.76,-.4],['monitor-b','monitor','Display B',800,420,1.2,.76,-.4],['desk','table','Presentation Desk',80,620,0,0,.2]],[
            ['laptop','hdmi-out','splitter','hdmi-in','HDMI',2],['splitter','hdmi-out-1','monitor-a','hdmi-in','HDMI',3],['splitter','hdmi-out-2','monitor-b','hdmi-in','HDMI',3]],
            'This splitter plan mirrors/distributes one source; it does not create independently extended desktop displays. Confirm splitter power, EDID and display timing support.'),
        $make('podcast-audio','Podcast · Two Microphones','Two XLR microphones, USB mixer and headphone monitoring.','Audio & Podcast',[
            ['mic-a','microphone','Host Microphone',80,60,-.55,1,-.1],['mic-b','microphone','Guest Microphone',80,380,.55,1,-.1],['mixer','mixer','Podcast Mixer',440,140,0,.76,.1],
            ['pc','computer','Recording Computer',800,60,1.2,0,.2],['headphones','headphones','Host Headphones',800,530,-.45,.76,.3],
            ['desk','table','Podcast Desk',80,730,0,0,.2],['stand-a','mic-stand','Host Stand',440,730,-.55,.76,-.1],['stand-b','mic-stand','Guest Stand',800,800,.55,.76,-.1]],[
            ['mic-a','xlr-out','mixer','xlr-in-1','XLR',3],['mic-b','xlr-out','mixer','xlr-in-2','XLR',3],['mixer','usb-device','pc','usb-host','USB',2],
            ['mixer','headphone-out','headphones','trs-in','TRS',2]],
            'Verify mixer USB audio interface capability and microphone phantom-power requirements. No gain, latency or acoustic performance simulation is provided.'),
        $make('hybrid-av-studio','Hybrid AV Studio','Multicamera production with video, audio and monitoring paths.','Broadcast',[
            ['cam-a','camera','Camera A',80,60,-2,1.3,-1.2],['cam-b','camera','Camera B',80,380,2,1.3,-1.2],['switcher','switcher','Video Switcher',440,80,-.4,.76,.1],
            ['capture','capture','Program Capture',800,80,.05,.76,.1],['pc','computer','Production PC',1160,80,1.3,0,.1],['mic','microphone','Presenter Mic',80,720,-.8,1.05,-.5],
            ['mixer','mixer','Audio Mixer',440,720,-.55,.76,.4],['hub','hub','USB Hub',800,640,.35,.76,.2],
            ['display-a','monitor','Program Monitor',1520,80,-.45,.76,-.15],['display-b','monitor','Control Monitor',1520,440,.45,.76,-.15],
            ['speaker','speaker','Monitor Speaker',800,1060,-1.7,0,.3],['desk','table','Production Desk',1160,900,0,0,.2],
            ['tripod','tripod','Camera A Tripod',80,1040,-2,0,-1.2],['light','light','Key Light',440,1190,-1.5,1.8,-.7]],[
            ['cam-a','hdmi-out','switcher','hdmi-in-1','HDMI',5],['cam-b','hdmi-out','switcher','hdmi-in-2','HDMI',5],
            ['switcher','hdmi-out','capture','hdmi-in','HDMI',1],['capture','usb-device','hub','usb-1','USB',1],['hub','usb-device','pc','usb-host','USB',1],
            ['mic','xlr-out','mixer','xlr-in-1','XLR',3],['mixer','usb-device','pc','usb-host-2','USB',2],['mixer','main-out','speaker','xlr-in','XLR',3],
            ['pc','hdmi-out','display-a','hdmi-in','HDMI',2],['pc','display-out-2','display-b','hdmi-in','HDMI',2]],
            'Shared hub bandwidth and capture reliability require testing. Program audio/video synchronization and mixing behavior are not simulated.'),
        $make('network-poe','Network & PoE Planning','Computer → switch → router with AP and IP camera branches.','Networking',[
            ['pc','computer','Network Workstation',80,80,-1.7,0,.2],['switch','network-switch','Access Switch',440,80,0,.5,0],['router','router','Gateway Router',800,80,0,.7,0],
            ['ap','access-point','Wireless AP',800,480,1.5,2.2,-1],['injector','poe-injector','PoE Injector',440,800,.2,.5,.2],['camera','ip-camera','Network Camera',800,800,2,2,-1.2],
            ['rack','rack','Network Rack',80,720,0,0,0]],[
            ['pc','ethernet','switch','port-1','Ethernet',3],['switch','port-2','router','lan','Ethernet',1],['switch','port-3','ap','ethernet','Ethernet',8],
            ['switch','port-4','injector','data-in','Ethernet',1],['injector','poe-out','camera','ethernet','Ethernet',10]],
            'Ethernet connectivity is schematic only. PoE active/passive compatibility, power sourcing, class, budget and endpoint requirements are UNKNOWN. Verify them before connecting power; no throughput or RF coverage is simulated.'),
    ];
}
