<?php
declare(strict_types=1);

/** Generic, editable planning examples. No manufacturer specifications are asserted. */
function rt_seed_catalog(): array
{
    $port = static fn(string $id, string $label, string $connector, string $direction, string $signal, ?string $role = null): array => [
        'id'=>$id,'label'=>$label,'connector'=>$connector,'direction'=>$direction,'signal'=>$signal,'protocol'=>null,'role'=>$role,'verified'=>false,
    ];
    $hdmiOut = $port('hdmi-out','HDMI OUT','HDMI','out','video','source');
    $hdmiIn = $port('hdmi-in','HDMI IN','HDMI','in','video','sink');
    $usbDevice = $port('usb-device','USB device','USB-C','bidirectional','data','device');
    $usbHost = $port('usb-host','USB host','USB-A','bidirectional','data','host');
    $ethernet = $port('ethernet','Ethernet','RJ45','bidirectional','data');
    $power = $port('power-in','DC power IN','DC barrel','in','power','sink');
    $rows = [];
    $add = static function(string $id,string $name,string $kind,string $category,string $description,array $ports,array $size,array $specs=[]) use (&$rows): void {
        $featured=in_array($kind,['camera','switcher','capture','hub','microphone','mixer'],true);
        $rows[]=['id'=>$id,'name'=>$name,'brand'=>'Generic','model'=>'Planning example','category'=>$category,'kind'=>$kind,
            'description'=>'Generic editable planning model. '.$description.' Port capabilities and dimensions require verification against your equipment.',
            'image'=>$featured?'assets/images/equipment-sheet.png':'','verification'=>'unknown',
            'dimensions'=>['width'=>$size[0],'depth'=>$size[1],'height'=>$size[2]],'ports'=>$ports,
            'specs'=>array_merge(['Data status'=>'Unknown / verify before installation','Geometry'=>'Estimated generic size, not manufacturer dimensions'], $specs),'ownerId'=>null];
    };
    $add('generic-camera','Studio Camera','camera','Cameras & Video','HDMI camera placeholder',[$hdmiOut,$power],[.16,.22,.13]);
    $add('generic-switcher','Video Switcher','switcher','Cameras & Video','Four-input HDMI switching concept',[
        $port('hdmi-in-1','HDMI IN 1','HDMI','in','video','sink'),$port('hdmi-in-2','HDMI IN 2','HDMI','in','video','sink'),
        $port('hdmi-in-3','HDMI IN 3','HDMI','in','video','sink'),$port('hdmi-in-4','HDMI IN 4','HDMI','in','video','sink'),$hdmiOut,$power],[.3,.16,.05]);
    $add('generic-capture','USB Capture Card','capture','Capture & Streaming','HDMI input to USB device conversion concept; UVC, resolution and bandwidth unknown',[$hdmiIn,$usbDevice],[.09,.05,.02],['USB video support'=>'Unknown; confirm UVC driver and bandwidth']);
    $add('generic-hub','USB Hub','hub','USB & Docking','One upstream device connection and four downstream hosts; power budget unknown',[
        $usbDevice,$port('usb-1','USB downstream 1','USB-A','bidirectional','data','host'),$port('usb-2','USB downstream 2','USB-A','bidirectional','data','host'),
        $port('usb-3','USB downstream 3','USB-A','bidirectional','data','host'),$port('usb-4','USB downstream 4','USB-A','bidirectional','data','host'),$power],[.11,.045,.02]);
    $add('generic-microphone','Studio Microphone','microphone','Audio','XLR microphone placeholder; phantom-power requirement unknown',[$port('xlr-out','XLR OUT','XLR-3','out','audio','source')],[.055,.055,.2],['Phantom power'=>'Unknown']);
    $add('generic-mixer','Audio Mixer','mixer','Audio','Two microphone inputs, stereo output, headphones and a hypothetical USB device interface',[
        $port('xlr-in-1','Mic IN 1','XLR-3','in','audio','sink'),$port('xlr-in-2','Mic IN 2','XLR-3','in','audio','sink'),
        $port('main-out','Main OUT','XLR-3','out','audio','source'),$port('headphone-out','Headphones','TRS 6.35mm','out','audio','source'),$usbDevice,$power],[.3,.24,.08],['USB audio support'=>'Unknown; verify interface/driver support']);
    $add('generic-computer','Production Computer','computer','Computers & Displays','Desktop workstation host',[
        $hdmiOut,$port('display-out-2','Display OUT 2','HDMI','out','video','source'),$usbHost,
        $port('usb-host-2','USB host 2','USB-A','bidirectional','data','host'),$ethernet,$port('ac-in','AC inlet','IEC C13/C14','in','power','sink')],[.22,.42,.45]);
    $add('generic-laptop','Production Laptop','computer','Computers & Displays','Portable host; USB-C video Alternate Mode unknown',[$hdmiOut,$usbHost,$port('usb-c','USB-C host','USB-C','bidirectional','data','host'),$power],[.34,.24,.025]);
    $add('generic-monitor','Production Monitor','monitor','Computers & Displays','HDMI display placeholder',[$hdmiIn,$power],[.61,.17,.43]);
    $add('generic-projector','Room Projector','monitor','Computers & Displays','Projection endpoint; throw and resolution unknown',[$hdmiIn,$ethernet,$power],[.3,.24,.12]);
    $add('generic-splitter','HDMI Splitter 1×2','splitter','Adapters & Converters','Single signal distribution; does not imply independently extended displays',[
        $hdmiIn,$port('hdmi-out-1','HDMI OUT 1','HDMI','out','video','source'),$port('hdmi-out-2','HDMI OUT 2','HDMI','out','video','source'),$power],[.1,.07,.025],['Display behavior'=>'Mirroring/distribution planning example']);
    $add('generic-speaker','Powered Speaker','speaker','Audio','Active loudspeaker placeholder',[$port('xlr-in','XLR IN','XLR-3','in','audio','sink'),$power],[.26,.25,.43]);
    $add('generic-headphones','Studio Headphones','headphones','Audio','Analog monitoring headphones',[$port('trs-in','Headphone IN','TRS 6.35mm','in','audio','sink')],[.18,.09,.2]);
    $add('generic-interface','USB Audio Interface','adapter','Audio','Two-channel audio conversion concept',[
        $port('xlr-in','XLR IN','XLR-3','in','audio','sink'),$port('line-out','Line OUT','TRS 6.35mm','out','audio','source'),$usbDevice],[.18,.13,.05]);
    $add('generic-router','Network Router','router','Networking','LAN and WAN Ethernet placeholder; routing configuration is not simulated',[
        $port('lan','LAN','RJ45','bidirectional','data'),$port('wan','WAN','RJ45','bidirectional','data'),$power],[.23,.16,.045]);
    $networkPorts=[];for($i=1;$i<=8;$i++)$networkPorts[]=$port('port-'.$i,'Port '.$i,'RJ45','bidirectional','data');
    $add('generic-network-switch','8-Port Network Switch','network','Networking','Ethernet switch; PoE and link rates unknown',array_merge($networkPorts,[$power]),[.28,.14,.045],['PoE'=>'Unknown; verify standard and per-port budget']);
    $add('generic-access-point','Wireless Access Point','network','Networking','AP endpoint; PoE requirement unknown',[$ethernet,$power],[.18,.18,.04],['PoE'=>'Unknown']);
    $add('generic-ip-camera','Network Camera','camera','Networking','IP camera endpoint; PoE requirement unknown',[$ethernet,$power],[.08,.14,.09],['PoE'=>'Unknown']);
    $add('generic-poe-injector','PoE Injector','adapter','Networking','Ethernet inline power concept; voltage, standard and power budget unknown',[
        $port('data-in','Data IN','RJ45','bidirectional','data'),$port('poe-out','Data / PoE OUT','RJ45','bidirectional','data'),$power],[.09,.055,.03],['PoE'=>'Unknown; check active/passive and standard compatibility']);
    $add('generic-dock','USB-C Dock','hub','USB & Docking','Dock concept; video Alternate Mode and charging capabilities unknown',[
        $usbDevice,$hdmiOut,$ethernet,$port('usb-1','USB downstream','USB-A','bidirectional','data','host'),$power],[.16,.07,.025]);
    $add('generic-usb-ethernet','USB Ethernet Adapter','adapter','Adapters & Converters','USB device to Ethernet concept',[$usbDevice,$ethernet],[.065,.025,.016]);
    $add('generic-usbc-hdmi','USB-C HDMI Adapter','adapter','Adapters & Converters','Requires compatible host video mode; connector shape alone is insufficient',[
        $port('usb-c-in','USB-C video IN','USB-C','in','video','sink'),$hdmiOut],[.05,.025,.013],['Alternate Mode'=>'Unknown; verify host and adapter']);
    $add('generic-hdmi-coupler','HDMI Coupler','adapter','Adapters & Converters','Passive joining example; signal integrity and supported formats unknown',[$hdmiIn,$hdmiOut],[.03,.02,.01]);
    $add('generic-hdmi-sdi','HDMI to SDI Converter','adapter','Adapters & Converters','Powered video format conversion concept',[
        $hdmiIn,$port('sdi-out','SDI OUT','BNC','out','video','source'),$power],[.08,.07,.025]);
    $add('generic-sdi-hdmi','SDI to HDMI Converter','adapter','Adapters & Converters','Powered video format conversion concept',[
        $port('sdi-in','SDI IN','BNC','in','video','sink'),$hdmiOut,$power],[.08,.07,.025]);
    $add('generic-audio-adapter','3.5mm to 6.35mm Adapter','adapter','Adapters & Converters','Passive stereo connector adaptation example',[
        $port('small-in','3.5mm IN','TRS 3.5mm','in','audio','sink'),$port('large-out','6.35mm OUT','TRS 6.35mm','out','audio','source')],[.04,.012,.012]);
    $add('generic-di-box','Direct Injection Box','adapter','Audio','Unbalanced to balanced audio concept; level, impedance and power requirements unknown',[
        $port('trs-in','Instrument IN','TRS 6.35mm','in','audio','sink'),$port('xlr-out','Balanced OUT','XLR-3','out','audio','source')],[.12,.08,.045]);
    $add('generic-power-supply','DC Power Supply','power','Power','Supply voltage, current and polarity must be entered and checked',[
        $port('ac-in','AC IN','IEC C13/C14','in','power','sink'),$port('dc-out','DC OUT','DC barrel','out','power','source')],[.1,.05,.03]);
    $add('generic-power-strip','Power Distribution Strip','power','Power','Outlet type and load limits unknown; electrical installation requires qualified review',[
        $port('ac-in','Supply IN','AC unspecified','in','power','sink'),$port('ac-out-1','Outlet 1','AC unspecified','out','power','source'),$port('ac-out-2','Outlet 2','AC unspecified','out','power','source')],[.3,.07,.04]);
    $add('generic-light','Studio LED Light','light','Lighting & Support','Light fixture; output, mounting and power unknown',[$power],[.26,.05,.22]);
    $add('generic-tripod','Camera Tripod','tripod','Lighting & Support','Tripod geometry; load and mount compatibility unknown',[],[.6,.6,1.35]);
    $add('generic-mic-stand','Microphone Stand','tripod','Lighting & Support','Microphone support; mounting dimensions unknown',[],[.3,.3,.65]);
    $add('generic-table','Studio Desk','table','Furniture & Racks','Desk dimensions are a user-adjustable planning estimate',[],[1.8,.8,.75]);
    $add('generic-chair','Studio Chair','chair','Furniture & Racks','Chair geometry is a simplified planning estimate',[],[.6,.6,1.1]);
    $add('generic-rack','Equipment Rack','rack','Furniture & Racks','Rack size and usable capacity unknown',[],[.6,.6,1.2]);

    // --- Extended Professional Studio & AV Library Additions ---

    // Cameras & Video
    $add('generic-ptz-camera','PTZ Broadcast Camera','camera','Cameras & Video','Robotic pan-tilt-zoom camera with concurrent HDMI, 3G-SDI, and IP streaming output. Supports remote VISCA/NDI control.',[
        $hdmiOut,$port('sdi-out','3G-SDI OUT','BNC','out','video','source'),$ethernet,$power],[.17,.19,.20],['Video Output'=>'1080p60 / 4K30','Optical Zoom'=>'20x optical','Control'=>'VISCA over IP / NDI / RS-422','PoE'=>'802.3at PoE+ supported']);
    $add('generic-teleprompter','Studio Teleprompter','monitor','Cameras & Video','17-inch through-the-glass prompter display with 70/30 beamsplitter glass and camera mounting sled.',[
        $hdmiIn,$power],[.45,.55,.40],['Glass'=>'70/30 Beamsplitter glass','Screen Size'=>'17-inch 400 nits','Resolution'=>'1920x1080']);
    $add('generic-matrix-switcher','4×4 HDMI Matrix Switcher','switcher','Cameras & Video','Independent 4-input by 4-output cross-point HDMI matrix router with front panel control and RS-232/IP automation.',[
        $port('hdmi-in-1','HDMI IN 1','HDMI','in','video','sink'),$port('hdmi-in-2','HDMI IN 2','HDMI','in','video','sink'),
        $port('hdmi-in-3','HDMI IN 3','HDMI','in','video','sink'),$port('hdmi-in-4','HDMI IN 4','HDMI','in','video','sink'),
        $port('hdmi-out-1','HDMI OUT 1','HDMI','out','video','source'),$port('hdmi-out-2','HDMI OUT 2','HDMI','out','video','source'),
        $port('hdmi-out-3','HDMI OUT 3','HDMI','out','video','source'),$port('hdmi-out-4','HDMI OUT 4','HDMI','out','video','source'),
        $port('ip-control','LAN / IP Control','RJ45','bidirectional','control'),$port('ac-in','AC Power IN','IEC C13/C14','in','power','sink')],[.44,.22,.044],['Bandwidth'=>'18 Gbps (HDMI 2.0b)','Control'=>'Web GUI / TCP/IP / RS-232','HDCP'=>'2.2 compliant']);
    $add('generic-field-monitor','7" Camera Field Monitor','monitor','Cameras & Video','High-brightness on-camera field monitor with HDMI input and loop-through output for directors or focus pullers.',[
        $hdmiIn,$port('hdmi-loop','HDMI Loop OUT','HDMI','out','video','source'),$port('headphone-out','Audio Monitor OUT','TRS 3.5mm','out','audio','source'),$power],[.19,.03,.12],['Brightness'=>'2200 nits daylight-viewable','Resolution'=>'1920x1200','Power'=>'NP-F battery plate or 12V DC']);
    $add('generic-multiviewer','4-Channel Quad Multiviewer','switcher','Cameras & Video','Hardware video processor that combines 4 independent HDMI video inputs into a single synchronized quad-split display output.',[
        $port('hdmi-in-1','HDMI IN 1','HDMI','in','video','sink'),$port('hdmi-in-2','HDMI IN 2','HDMI','in','video','sink'),
        $port('hdmi-in-3','HDMI IN 3','HDMI','in','video','sink'),$port('hdmi-in-4','HDMI IN 4','HDMI','in','video','sink'),
        $hdmiOut,$power],[.21,.13,.035],['Output Layouts'=>'Quad split, PIP, 1+3 preview, Fullscreen','Latency'=>'Ultra-low < 1 frame']);

    // Capture & Streaming
    $add('generic-hardware-encoder','Hardware Live Streaming Encoder','capture','Capture & Streaming','Standalone RTMP/SRT streaming appliance with onboard H.264/H.265 encoding and local SD card recording.',[
        $hdmiIn,$port('hdmi-loop','HDMI Loop OUT','HDMI','out','video','source'),$port('line-in','3.5mm Audio IN','TRS 3.5mm','in','audio','sink'),$ethernet,$power],[.14,.10,.03],['Protocols'=>'RTMP, RTMPS, SRT, RTSP, HLS','Max Bitrate'=>'30 Mbps','Encoding'=>'H.264 / HEVC hardware']);
    $add('generic-stream-deck','Broadcast Macro Controller','computer','Capture & Streaming','15 customizable LCD key pad for triggering switcher scenes, audio cues, overlays, and studio automation.',[
        $port('usb-c','USB-C to Host','USB-C','bidirectional','data','device')],[.12,.085,.025],['Keys'=>'15 customizable LCD keys','Connectivity'=>'USB 2.0 / USB-C bus powered']);

    // Audio
    $add('generic-wireless-mic','Dual Wireless Microphone Receiver','adapter','Audio','UHF dual-channel true diversity wireless microphone base station with balanced XLR channel outputs.',[
        $port('xlr-out-a','Channel A OUT','XLR-3','out','audio','source'),$port('xlr-out-b','Channel B OUT','XLR-3','out','audio','source'),
        $port('mix-out','Mixed Audio OUT','TRS 6.35mm','out','audio','source'),$power],[.22,.18,.044],['Frequency Band'=>'UHF 470 - 698 MHz','Operating Range'=>'Up to 100 m line of sight','Diversity'=>'True diversity analog reception']);
    $add('generic-shotgun-mic','Directional Shotgun Microphone','microphone','Audio','Supercardioid / lobar interference-tube shotgun microphone for high off-axis rejection in video shoots and dialog.',[
        $port('xlr-out','XLR OUT','XLR-3','out','audio','source')],[.022,.022,.28],['Polar Pattern'=>'Supercardioid / Lobar','Power Requirement'=>'48V Phantom Power (P48)','Frequency Response'=>'40 Hz - 20 kHz']);
    $add('generic-boundary-mic','Table Boundary Microphone','microphone','Audio','Low-profile tabletop boundary microphone with half-cardioid pickup pattern for conference tables and meeting rooms.',[
        $port('xlr-out','XLR Audio OUT','XLR-3','out','audio','source')],[.10,.08,.025],['Pattern'=>'Half-cardioid boundary','Power'=>'11V - 52V Phantom Power','Feature'=>'Programmable touch mute button']);
    $add('generic-audio-dsp','Commercial Audio DSP Processor','mixer','Audio','4-in / 4-out open architecture digital audio processor with Acoustic Echo Cancellation (AEC), EQ, and routing matrix.',[
        $port('xlr-in-1','Mic/Line IN 1','XLR-3','in','audio','sink'),$port('xlr-in-2','Mic/Line IN 2','XLR-3','in','audio','sink'),
        $port('xlr-in-3','Mic/Line IN 3','XLR-3','in','audio','sink'),$port('xlr-in-4','Mic/Line IN 4','XLR-3','in','audio','sink'),
        $port('xlr-out-1','Line OUT 1','XLR-3','out','audio','source'),$port('xlr-out-2','Line OUT 2','XLR-3','out','audio','source'),
        $port('xlr-out-3','Line OUT 3','XLR-3','out','audio','source'),$port('xlr-out-4','Line OUT 4','XLR-3','out','audio','source'),
        $ethernet,$usbDevice,$port('ac-in','AC Power IN','IEC C13/C14','in','power','sink')],[.48,.28,.044],['AEC'=>'Acoustic Echo Cancellation on all mic inputs','Dante'=>'4x4 Dante digital audio network channels','DSP Engine'=>'40-bit floating point']);
    $add('generic-subwoofer','Powered Studio Subwoofer','speaker','Audio','10-inch active bass reflex subwoofer with stereo crossover inputs and satellite speaker pass-through outputs.',[
        $port('xlr-in-l','Audio IN Left','XLR-3','in','audio','sink'),$port('xlr-in-r','Audio IN Right','XLR-3','in','audio','sink'),
        $port('xlr-out-l','Satellite OUT Left','XLR-3','out','audio','source'),$port('xlr-out-r','Satellite OUT Right','XLR-3','out','audio','source'),
        $port('ac-in','AC Power IN','IEC C13/C14','in','power','sink')],[.36,.40,.38],['Driver'=>'10-inch composite cone','Amplifier'=>'150W Class D','Frequency Range'=>'28 Hz - 150 Hz']);
    $add('generic-headphone-amp','4-Channel Headphone Amplifier','adapter','Audio','High-power 4-channel stereo headphone distribution unit with independent volume controls and dual master inputs.',[
        $port('trs-in-l','Main IN Left','TRS 6.35mm','in','audio','sink'),$port('trs-in-r','Main IN Right','TRS 6.35mm','in','audio','sink'),
        $port('hp-out-1','Headphone OUT 1','TRS 6.35mm','out','audio','source'),$port('hp-out-2','Headphone OUT 2','TRS 6.35mm','out','audio','source'),
        $port('hp-out-3','Headphone OUT 3','TRS 6.35mm','out','audio','source'),$port('hp-out-4','Headphone OUT 4','TRS 6.35mm','out','audio','source'),
        $power],[.22,.14,.045],['Outputs'=>'4x independent high-current amplifier stages','Impedance Range'=>'16 - 600 Ohms']);

    // Computers & Displays
    $add('generic-interactive-touch','75" Interactive Touch Display','monitor','Computers & Displays','Commercial 4K Ultra-HD interactive collaboration screen with 20-point multi-touch, USB HID touch passback, and internal PC slot.',[
        $hdmiIn,$port('hdmi-in-2','HDMI IN 2','HDMI','in','video','sink'),$port('touch-out','USB Touch Return','USB-B','bidirectional','data','device'),
        $ethernet,$port('ac-in','AC Power IN','IEC C13/C14','in','power','sink')],[1.71,.10,1.02],['Panel'=>'75-inch 4K UHD 3840x2160','Touch Technology'=>'Zero-bonding 20-point Infrared Touch','Brightness'=>'450 cd/m²']);
    $add('generic-tablet','Control Tablet / iPad Surface','computer','Computers & Displays','11-inch touchscreen control surface running digital mixer remote control, camera shading, or teleprompter app.',[
        $port('usb-c','USB-C Host/Charge','USB-C','bidirectional','data','host')],[.25,.18,.008],['Screen'=>'11-inch Liquid Retina','Networking'=>'Wi-Fi 6E / Bluetooth 5.3','Control App'=>'Companion / Mixing Station / PTZ Control']);

    // Networking
    $ports16=[];for($i=1;$i<=16;$i++)$ports16[]=$port('port-'.$i,'Port '.$i,'RJ45','bidirectional','data');
    $add('generic-switch-16-poe','16-Port Managed PoE+ Switch','network','Networking','Layer 2+ managed rackmount switch with 16 Gigabit PoE+ ports (802.3at) and 2 SFP fiber uplink ports. 250W PoE budget.',
        array_merge($ports16,[$port('ac-in','AC Power IN','IEC C13/C14','in','power','sink')]),[.44,.26,.044],['PoE Standards'=>'IEEE 802.3af/at PoE+ on all 16 ports','PoE Budget'=>'250W total system budget','VLAN / QoS'=>'Dante & NDI QoS prioritization supported']);
    $ports24=[];for($i=1;$i<=24;$i++)$ports24[]=$port('p-'.$i,'Port '.$i,'RJ45','bidirectional','data');
    $add('generic-patch-panel','24-Port Cat6 Patch Panel','network','Networking','1U 19-inch rackmount patch panel with 24 shielded RJ45 female-to-female feedthrough couplers for clean studio rack cabling.',
        $ports24,[.48,.08,.044],['Standard'=>'TIA/EIA-568-C.2 Cat6 Shielded (10GBASE-T up to 55m)','Configuration'=>'1U 24-Port Keystone Feedthrough']);
    $add('generic-dante-bridge','Dante 2×2 Audio Network Bridge','adapter','Networking','Compact PoE-powered network audio interface providing 2 channels of analog audio input and 2 channels output over Dante IP.',[
        $port('ethernet','Dante Primary / PoE','RJ45','bidirectional','data'),
        $port('xlr-in-1','Analog Audio IN 1','XLR-3','in','audio','sink'),$port('xlr-in-2','Analog Audio IN 2','XLR-3','in','audio','sink'),
        $port('xlr-out-1','Analog Audio OUT 1','XLR-3','out','audio','source'),$port('xlr-out-2','Analog Audio OUT 2','XLR-3','out','audio','source')],[.12,.08,.03],['Network Protocol'=>'Audinate Dante / AES67','Sample Rates'=>'44.1, 48, 96 kHz / 24-bit','PoE'=>'802.3af Class 1 (PoE powered)']);
    $add('generic-hdbaset-tx','HDBaseT HDMI Transmitter','adapter','Networking','Extends uncompressed 4K HDMI video, bi-directional RS-232, and power (PoC) over a single Cat6/7 cable up to 100 meters.',[
        $hdmiIn,$port('hdbaset-out','HDBaseT Link OUT','RJ45','bidirectional','data'),$power],[.11,.07,.024],['Transmission Distance'=>'100 m @ 1080p, 70 m @ 4K60 (4:2:0)','Cable Requirement'=>'Cat6a / Cat7 Shielded Twisted Pair','PoC'=>'Power over Cable bi-directional']);
    $add('generic-hdbaset-rx','HDBaseT HDMI Receiver','adapter','Networking','Receives uncompressed HDMI video, bi-directional RS-232, and power from an HDBaseT transmitter over Cat6/7 cable.',[
        $port('hdbaset-in','HDBaseT Link IN','RJ45','bidirectional','data'),$hdmiOut,$power],[.11,.07,.024],['Transmission Distance'=>'100 m @ 1080p, 70 m @ 4K60','HDCP'=>'HDCP 2.2 compliant']);

    // Power & Protection
    $add('generic-ups','1500VA Rackmount UPS','power','Power','True sine wave battery backup power supply with surge protection and USB/SNMP network monitoring card.',[
        $port('ac-in','Main Utility IN','IEC C13/C14','in','power','sink'),
        $port('ac-out-1','Battery Outlet 1','IEC C13/C14','out','power','source'),$port('ac-out-2','Battery Outlet 2','IEC C13/C14','out','power','source'),
        $port('ac-out-3','Battery Outlet 3','IEC C13/C14','out','power','source'),$port('ac-out-4','Battery Outlet 4','IEC C13/C14','out','power','source'),
        $port('usb-data','UPS Management','USB-B','bidirectional','data','device')],[.44,.48,.088],['Capacity'=>'1500VA / 1350 Watts','Waveform'=>'Pure Sine Wave','Transfer Time'=>'4 ms typical']);
    $add('generic-power-conditioner','Power Conditioner & Sequencer','power','Power','19-inch 1U power distribution conditioner with linear filtering, high-voltage surge shutdown, and 3-stage delayed power sequencing.',[
        $port('ac-in','Main Utility IN','IEC C13/C14','in','power','sink'),
        $port('ac-out-1','Sequenced Bank 1','IEC C13/C14','out','power','source'),$port('ac-out-2','Sequenced Bank 2','IEC C13/C14','out','power','source'),
        $port('ac-out-3','Sequenced Bank 3','IEC C13/C14','out','power','source')],[.48,.27,.044],['Current Rating'=>'16A continuous (230V/120V)','Protection'=>'Extreme Voltage Shutdown (EVS)','Sequencing'=>'3 delayed turn-on zones to protect speakers']);

    // Lighting & Support
    $add('generic-rgb-tube-light','RGBWW LED Pixel Tube Light','light','Lighting & Support','1-meter handheld or magnetic mount wireless RGBWW pixel tube with internal battery, wireless DMX (CRMX), and Bluetooth app control.',[
        $power,$port('usb-c','USB-C Data & Charge','USB-C','bidirectional','data','device')],[.045,.045,1.00],['Color Temp'=>'2000K - 10000K + full RGB gamut','CRI / TLCI'=>'96+ / 98+','Battery Runtime'=>'Approx. 2 hours at 100% output']);
    $add('generic-dmx-controller','DMX Stage Lighting Controller','switcher','Lighting & Support','Standard 512-channel DMX operator console with faders, scene presets, chases, and USB backup for studio fixtures and moving heads.',[
        $port('dmx-out','DMX-512 OUT','XLR-3','out','control','source'),$power,$usbHost],[.48,.13,.07],['Universes'=>'1 DMX-512 universe (512 channels)','Faders'=>'16 channel faders + speed/fade controls']);
    $add('generic-boom-arm','Broadcast Microphone Boom Arm','tripod','Lighting & Support','Heavy-duty studio swivel boom arm with integrated cable channel and internal springs for quiet on-air microphone positioning.',
        [],[.10,.10,.85],['Payload'=>'Supports microphones up to 2.0 kg','Reach'=>'Horizontal reach 98 cm','Rotation'=>'360 degree base rotation']);

    // Cables & Connectors
    $add('generic-cable-sdi','SDI BNC Video Cable','cable','Cables & Connectors','Unassigned spare/accessory item; routed connections are counted separately',[
        $port('end-a','End A','BNC','bidirectional','video'),$port('end-b','End B','BNC','bidirectional','video')],[.06,.06,.015],['Length'=>'Unknown; enter nominal length on routed cable','Impedance'=>'75 Ohm precision broadcast coaxial']);
    $add('generic-cable-aux','3.5mm Stereo Aux Cable','cable','Cables & Connectors','Unassigned spare/accessory item; routed connections are counted separately',[
        $port('end-a','End A','TRS 3.5mm','bidirectional','audio'),$port('end-b','End B','TRS 3.5mm','bidirectional','audio')],[.06,.06,.015],['Length'=>'Unknown; enter nominal length on routed cable']);
    $add('generic-cable-power','IEC C13 Power Cable','cable','Cables & Connectors','Unassigned spare/accessory item; routed connections are counted separately',[
        $port('end-a','End A','IEC C13/C14','bidirectional','power'),$port('end-b','End B','AC unspecified','bidirectional','power')],[.06,.06,.02],['Length'=>'Unknown; enter nominal length on routed cable','Rating'=>'250V / 10A']);
    foreach ([['hdmi','HDMI Cable','HDMI','video'],['usb','USB Cable','USB-C','data'],['xlr','XLR Cable','XLR-3','audio'],['ethernet','Ethernet Cable','RJ45','data'],['trs','TRS Cable','TRS 6.35mm','audio']] as [$id,$name,$connector,$signal]) {
        $add('generic-cable-'.$id,$name,'cable','Cables & Connectors','Unassigned spare/accessory item; routed connections are counted separately',[
            $port('end-a','End A',$connector,'bidirectional',$signal),$port('end-b','End B',$connector,'bidirectional',$signal)],[.06,.06,.015],['Length'=>'Unknown; enter nominal length on routed cable']);
    }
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
