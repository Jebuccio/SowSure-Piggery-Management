(function () {
    const lang = (document.documentElement.getAttribute('data-lang') || 'en').toLowerCase();
    if (lang === 'en') return;

    const dict = {
        tl: {
            // Navigation & Common
            'Smart piggery management': 'Matalinong pamamahala ng babuyan',
            'Dashboard': 'Dashboard',
            'Sows': 'Mga Inahin',
            'Breeding records': 'Talaan ng Pagpapalahi',
            'Care activities': 'Mga Gawain sa Pag-aalaga',
            'Gestation schedule': 'Iskedyul ng Pagbubuntis',
            'Sign out': 'Mag-sign out',
            '← Back to dashboard': '← Bumalik sa dashboard',
            'Save profile changes': 'I-save ang pagbabago',
            'Dark mode': 'Dark mode',
            'Light mode': 'Light mode',
            'SowSure supports farm record-keeping and does not replace veterinary advice.': 'Sinusuportahan ng SowSure ang pagtatala sa bukid at hindi pinapalitan ang payo ng beterinaryo.',

            // Profile Page
            'Account & Farm': 'Account at Bukid',
            'Profile settings': 'Mga setting ng profile',
            'Manage your farm identity, profile photo, and language preference.': 'Pamahalaan ang pagkakakilanlan ng iyong bukid, larawan sa profile, at wika.',
            'Editable Details': 'Maaaring Baguhin',
            'Farm & account profile': 'Profile ng bukid at account',
            'Full name': 'Buong pangalan',
            'Farm name': 'Pangalan ng bukid',
            'Username': 'Username',
            'Phone number': 'Numero ng telepono',
            'Language': 'Wika',
            'Active Sows': 'Aktibong Inahin',
            'Handle': 'Username',
            'Account email': 'Email ng account',
            'Member since': 'Miyembro mula noong',
            'Timezone': 'Oras (Timezone)',
            'Change & resize photo': 'Palitan at i-resize ang larawan',
            'Upload & resize photo': 'Mag-upload at i-resize ng larawan',
            'Resize & crop profile photo': 'I-resize at i-crop ang larawan sa profile',
            'Drag to reposition and use the slider to zoom.': 'I-drag upang ayusin ang posisyon at gamitin ang slider upang mag-zoom.',
            'Zoom': 'Zoom',
            'Cancel': 'Kanselahin',
            'Apply & upload (400×400)': 'Ilapat at i-upload (400×400)',
            'You can use this username to sign in.': 'Maaari mong gamitin ang username na ito sa pag-sign in.',
            'Optional contact number linked to your account.': 'Opsyonal na numero ng telepono na nakakonekta sa iyong account.',
            'Choose English, Tagalog, or Bisaya for your workspace interface and SowSure AI.': 'Pumili ng English, Tagalog, o Bisaya para sa iyong workspace at SowSure AI.',
            'Email address and password credentials are secured through Supabase Auth.': 'Ang email address at password ay protektado ng Supabase Auth.',

            // Dashboard
            'SOWSURE AI COPILOT': 'SOWSURE AI COPILOT',
            'Live Herd Connected': 'Nakakonekta ang Kawan',
            'Open Full Workspace →': 'Buksan ang Buong Workspace →',
            'Ask SowSure AI anything in English, Tagalog, or Bisaya...': 'Magtanong sa SowSure AI sa English, Tagalog, o Bisaya...',
            'Ask AI ➤': 'Magtanong ➤',
            'Daily farm briefing': 'Araw-araw na ulat ng bukid',
            '114-day farrowing prep': '114-araw na paghahanda sa panganganak',
            'Isolated sow checklist': 'Checklist ng nakahiwalay na inahin',
            'Gestation care routine': 'Gawain sa pag-aalaga ng buntis',
            'ACTIVE SOWS': 'AKTIBONG INAHIN',
            'Active sows': 'Aktibong inahin',
            'Current herd records': 'Kasalukuyang talaan ng kawan',
            'UPCOMING FARROWING': 'PAPARATING NA PANGANGANAK',
            'Upcoming farrowing': 'Paparating na panganganak',
            'Latest relevant records': 'Pinakabagong talaan',
            'UPCOMING CARE': 'PAPARATING NA PAG-AALAGA',
            'Incomplete activities': 'Hindi pa tapos na gawain',
            'OVERDUE CARE': 'LAMPAS NA PAG-AALAGA',
            'Nothing overdue': 'Walang lampas sa oras',
            'GESTATION': 'PAGBUBUNTIS',
            'View schedule': 'Tingnan ang iskedyul',
            'CARE AGENDA': 'AGENDA SA PAG-AALAGA',
            'Coming up': 'Mga paparating',
            'View care': 'Tingnan ang pag-aalaga',
            'No upcoming care scheduled.': 'Walang naka-iskedyul na pag-aalaga.',
            'Schedule an activity': 'Mag-iskedyul ng gawain',
            'Add sow': 'Magdagdag ng inahin',
            '+ Add sow': '+ Magdagdag ng inahin',
            'Schedule care': 'Mag-iskedyul ng pag-aalaga',
            '+ Schedule care': '+ Mag-iskedyul ng pag-aalaga',

            // Dashboard Sow Card & Shortcuts
            'View details': 'Tingnan ang detalye',
            'Delete permanently': 'Permanenteng burahin',
            'SHORTCUTS': 'MGA SHORTCUT',
            'Quick actions': 'Mabilisang aksyon',
            'Add a sow': 'Magdagdag ng inahin',
            'Create a herd record': 'Gumawa ng talaan ng inahin',
            'Record breeding': 'Magtala ng pagpapalahi',
            'Calculate farrowing': 'Kalkulahin ang panganganak',
            'Plan the next activity': 'Planuhin ang susunod na gawain',
            'Open schedule': 'Buksan ang iskedyul',
            'Review gestation dates': 'Suriin ang petsa ng pagbubuntis',

            // Sows Page
            'HERD RECORDS': 'MGA TALAAN NG KAWAN',
            'Sow management': 'Pamamahala ng mga inahin',
            'Know your herd, track profile photos, and keep every record current.': 'Kilalanin ang iyong kawan, subaybayan ang mga larawan, at panatilihing bago ang bawat tala.',
            'In active herd': 'Sa aktibong kawan',
            'GESTATING / BRED': 'BUNTIS / PINALAHIAN',
            'With breeding records': 'May talaan ng pagpapalahi',
            'NEEDS ATTENTION': 'KAILANGAN NG ATENSYON',
            'All healthy': 'Lahat ay malusog',
            'ARCHIVED': 'NAKA-ARCHIVE',
            'Historical records': 'Mga nakaraang tala',
            'Search by sow name, tag number, or notes...': 'Maghanap gamit ang pangalan ng inahin, tag number, o tala...',
            'All statuses': 'Lahat ng kalagayan',
            'Change photo': 'Palitan ang larawan',
            '+ Breed': '+ Ipalahi',
            'Healthy': 'Malusog',
            'Breeding': 'Pinapalahian',
            'Gestating': 'Buntis',
            'Isolated': 'Nakahiwalay',

            // Breeding Page
            'BREEDING HISTORY': 'KASAYSAYAN NG PAGPAPALAHI',
            'Breeding Records': 'Mga Talaan ng Pagpapalahi',
            'Every breeding stays in history; 114-day expected farrowing is tracked automatically.': 'Ang bawat pagpapalahi ay nakatala; awtomatikong sinusubaybayan ang 114-araw na panganganak.',
            'TOTAL BREEDINGS': 'KABUUANG PAGPAPALAHI',
            'Recorded matings': 'Naitalang pagpapalahi',
            'ACTIVE GESTATION': 'AKTIBONG PAGBUBUNTIS',
            'Awaiting farrowing': 'Naghihintay ng panganganak',
            'DUE WITHIN 14 DAYS': 'MANGANGANAK SA LOOB NG 14 ARAW',
            'Prepare farrowing pen': 'Ihanda ang kulungan sa panganganak',
            'Search sow name, tag number, or notes...': 'Maghanap ng pangalan ng inahin, tag number, o tala...',
            'BREEDING DATE': 'PETSA NG PAGPAPALAHI',
            'EXPECTED FARROWING': 'INAASAHANG PANGANGANAK',
            'View sow': 'Tingnan ang inahin',
            'Edit record': 'I-edit ang tala',
            'Add breeding': 'Magdagdag ng pagpapalahi',
            '+ Add breeding': '+ Magdagdag ng pagpapalahi',

            // Care Page
            'HERD HEALTH & ROUTINE': 'KALUSUGAN AT GAWAIN NG KAWAN',
            'Care Activities': 'Mga Gawain sa Pag-aalaga',
            'Track vaccinations, deworming, checkups, and daily care across your sows.': 'Subaybayan ang pagbabakuna, pagpupurga, pagsusuri, at pang-araw-araw na pag-aalaga.',
            'UPCOMING': 'PAPARATING',
            'Scheduled care': 'Naka-iskedyul na pag-aalaga',
            'OVERDUE': 'LAMPAS SA ORAS',
            'All caught up': 'Nasa tamang oras ang lahat',
            'COMPLETED': 'TAPOS NA',
            'Finished records': 'Tapos na mga tala',
            'Search sow name, tag number, or activity type...': 'Maghanap ng pangalan ng inahin, tag number, o uri ng gawain...',
            'No care activities scheduled yet': 'Wala pang naka-iskedyul na gawain sa pag-aalaga',
            'Schedule vaccinations, iron shots, or health checkups for your sows.': 'Mag-iskedyul ng bakuna, iron shot, o pagsusuri sa kalusugan para sa iyong mga inahin.',
            '+ Schedule care activity': '+ Mag-iskedyul ng gawain',

            // Schedule / Calendar Page
            '114-DAY SCHEDULE & FARM PLANNER': '114-ARAW NA ISKEDYUL AT PLANNER NG BUKID',
            'Gestation & Farm Calendar': 'Kalendaryo ng Pagbubuntis at Bukid',
            'Browse expected farrowing dates, scheduled care, and add custom notes to any calendar date.': 'Tingnan ang inaasahang petsa ng panganganak, pag-aalaga, at magdagdag ng tala sa anumang petsa.',
            'Today': 'Ngayon',
            'TODAY': 'NGAYON',
            'Farrowing': 'Panganganak',
            'Care': 'Pag-aalaga',
            'Date Note': 'Tala sa Petsa',
            'No events or notes on this date.': 'Walang kaganapan o tala sa petsang ito.',
            'Title (optional)': 'Pamagat (opsyonal)',
            'e.g., Check heat, Feed delivery, Pen prep': 'hal., Suriin ang paglalandi, Paghahatid ng feeds',
            'Note': 'Tala',
            'Write farm, breeding, or reminder notes for this date...': 'Magsulat ng tala para sa bukid, pagpapalahi, o paalala sa petsang ito...',
            'Save date note': 'I-save ang tala sa petsa',
        },
        ceb: {
            // Navigation & Common
            'Smart piggery management': 'Maalamong pagdumala sa baboyan',
            'Dashboard': 'Dashboard',
            'Sows': 'Mga Anay',
            'Breeding records': 'Rekord sa Pagpaliwat',
            'Care activities': 'Mga Buluhaton sa Pag-atiman',
            'Gestation schedule': 'Iskedyul sa Pagmabdos',
            'Sign out': 'Pag-sign out',
            '← Back to dashboard': '← Balik sa dashboard',
            'Save profile changes': 'I-save ang kausaban',
            'Dark mode': 'Dark mode',
            'Light mode': 'Light mode',
            'SowSure supports farm record-keeping and does not replace veterinary advice.': 'Ang SowSure nagsuporta sa pagrekord sa umahan ug dili mopuli sa tambag sa beterinaryo.',

            // Profile Page
            'Account & Farm': 'Account ug Umahan',
            'Profile settings': 'Mga setting sa profile',
            'Manage your farm identity, profile photo, and language preference.': 'Dumalahon ang impormasyon sa imong umahan, hulagway sa profile, ug pinulongan.',
            'Editable Details': 'Mahimong Usbon',
            'Farm & account profile': 'Profile sa umahan ug account',
            'Full name': 'Tibuok ngalan',
            'Farm name': 'Ngalan sa umahan',
            'Username': 'Username',
            'Phone number': 'Numero sa telepono',
            'Language': 'Pinulongan',
            'Active Sows': 'Aktibong mga Anay',
            'Handle': 'Username',
            'Account email': 'Email sa account',
            'Member since': 'Miyembro sukad',
            'Timezone': 'Oras (Timezone)',
            'Change & resize photo': 'Ilisi ug i-resize ang hulagway',
            'Upload & resize photo': 'Pag-upload ug i-resize og hulagway',
            'Resize & crop profile photo': 'I-resize ug i-crop ang hulagway sa profile',
            'Drag to reposition and use the slider to zoom.': 'I-drag aron ibalhin ang posisyon ug gamita ang slider aron mag-zoom.',
            'Zoom': 'Zoom',
            'Cancel': 'Kanselahon',
            'Apply & upload (400×400)': 'I-apply ug i-upload (400×400)',
            'You can use this username to sign in.': 'Magamit nimo kini nga username sa pag-sign in.',
            'Optional contact number linked to your account.': 'Opsyonal nga numero sa telepono nga nakakonektar sa imong account.',
            'Choose English, Tagalog, or Bisaya for your workspace interface and SowSure AI.': 'Pili og English, Tagalog, o Bisaya para sa imong workspace ug SowSure AI.',
            'Email address and password credentials are secured through Supabase Auth.': 'Ang email address ug password protektado pinaagi sa Supabase Auth.',

            // Dashboard
            'SOWSURE AI COPILOT': 'SOWSURE AI COPILOT',
            'Live Herd Connected': 'Nakakonekta ang Panon',
            'Open Full Workspace →': 'Ablihi ang Tibuok Workspace →',
            'Ask SowSure AI anything in English, Tagalog, or Bisaya...': 'Pangutana sa SowSure AI sa English, Tagalog, o Bisaya...',
            'Ask AI ➤': 'Pangutana ➤',
            'Daily farm briefing': 'Adlaw-adlaw nga taho sa umahan',
            '114-day farrowing prep': '114-ka-adlaw nga pagpangandam sa pagpanganak',
            'Isolated sow checklist': 'Checklist sa gilain nga anay',
            'Gestation care routine': 'Buluhaton sa pag-atiman sa mabdos',
            'ACTIVE SOWS': 'AKTIBONG MGA ANAY',
            'Active sows': 'Aktibong mga anay',
            'Current herd records': 'Kasamtangang rekord sa panon',
            'UPCOMING FARROWING': 'UMAABOT NGA PAGPANGANAK',
            'Upcoming farrowing': 'Umaabot nga pagpanganak',
            'Latest relevant records': 'Pinakabag-ong mga rekord',
            'UPCOMING CARE': 'UMAABOT NGA PAG-ATIMAN',
            'Incomplete activities': 'Wala pa mahuman nga buluhaton',
            'OVERDUE CARE': 'LAPAS SA ORAS NGA PAG-ATIMAN',
            'Nothing overdue': 'Walay lapas sa oras',
            'GESTATION': 'PAGMABDOS',
            'View schedule': 'Tan-awa ang iskedyul',
            'CARE AGENDA': 'AGENDA SA PAG-ATIMAN',
            'Coming up': 'Mga umaabot',
            'View care': 'Tan-awa ang pag-atiman',
            'No upcoming care scheduled.': 'Walay naka-iskedyul nga pag-atiman.',
            'Schedule an activity': 'Pag-iskedyul og buluhaton',
            'Add sow': 'Pagdugang og anay',
            '+ Add sow': '+ Pagdugang og anay',
            'Schedule care': 'Pag-iskedyul og pag-atiman',
            '+ Schedule care': '+ Pag-iskedyul og pag-atiman',

            // Dashboard Sow Card & Shortcuts
            'View details': 'Tan-awa ang detalye',
            'Delete permanently': 'Permanenteng papason',
            'SHORTCUTS': 'MGA SHORTCUT',
            'Quick actions': 'Dali nga mga aksyon',
            'Add a sow': 'Pagdugang og anay',
            'Create a herd record': 'Paghimo og rekord sa anay',
            'Record breeding': 'I-rekord ang pagpaliwat',
            'Calculate farrowing': 'Kwentaha ang pagpanganak',
            'Plan the next activity': 'Planoha ang sunod nga buluhaton',
            'Open schedule': 'Ablihi ang iskedyul',
            'Review gestation dates': 'Susiha ang petsa sa pagmabdos',

            // Sows Page
            'HERD RECORDS': 'MGA REKORD SA PANON',
            'Sow management': 'Pagdumala sa mga anay',
            'Know your herd, track profile photos, and keep every record current.': 'Ilha ang imong panon, subaya ang mga hulagway, ug ipabiling bag-o ang matag rekord.',
            'In active herd': 'Sa aktibong panon',
            'GESTATING / BRED': 'MABDOS / GIPALIWATAN',
            'With breeding records': 'May rekord sa pagpaliwat',
            'NEEDS ATTENTION': 'NAGKINAHANGLAN OG ATENSYON',
            'All healthy': 'Himsog ang tanan',
            'ARCHIVED': 'GI-ARCHIVE',
            'Historical records': 'Mga nangaging rekord',
            'Search by sow name, tag number, or notes...': 'Pangita gamit ang ngalan sa anay, tag number, o nota...',
            'All statuses': 'Tanang kahimtang',
            'Change photo': 'Ilisi ang hulagway',
            '+ Breed': '+ Paliwati',
            'Healthy': 'Himsog',
            'Breeding': 'Gipaliwatan',
            'Gestating': 'Mabdos nga anay',
            'Isolated': 'Gilain',

            // Breeding Page
            'BREEDING HISTORY': 'KASAYSAYAN SA PAGPALIWAT',
            'Breeding Records': 'Mga Rekord sa Pagpaliwat',
            'Every breeding stays in history; 114-day expected farrowing is tracked automatically.': 'Ang matag pagpaliwat magpabilin sa kasaysayan; awtomatikong gisubay ang 114-ka-adlaw nga pagpanganak.',
            'TOTAL BREEDINGS': 'KINATIBUK-ANG PAGPALIWAT',
            'Recorded matings': 'Narekord nga pagpaliwat',
            'ACTIVE GESTATION': 'AKTIBONG PAGMABDOS',
            'Awaiting farrowing': 'Nagpaabot sa pagpanganak',
            'DUE WITHIN 14 DAYS': 'MANGANAK SULOD SA 14 KA ADLAW',
            'Prepare farrowing pen': 'Andama ang tangkal sa pagpanganak',
            'Search sow name, tag number, or notes...': 'Pangita og ngalan sa anay, tag number, o nota...',
            'BREEDING DATE': 'PETSA SA PAGPALIWAT',
            'EXPECTED FARROWING': 'GIPAABOT NGA PAGPANGANAK',
            'View sow': 'Tan-awa ang anay',
            'Edit record': 'I-edit ang rekord',
            'Add breeding': 'Pagdugang og pagpaliwat',
            '+ Add breeding': '+ Pagdugang og pagpaliwat',

            // Care Page
            'HERD HEALTH & ROUTINE': 'PANGLAWAS UG BULUHATON SA PANON',
            'Care Activities': 'Mga Buluhaton sa Pag-atiman',
            'Track vaccinations, deworming, checkups, and daily care across your sows.': 'Subaya ang pagbakuna, pagpurga, pagsusi, ug adlaw-adlaw nga pag-atiman sa imong mga anay.',
            'UPCOMING': 'UMAABOT',
            'Scheduled care': 'Naka-iskedyul nga pag-atiman',
            'OVERDUE': 'LAPAS SA ORAS',
            'All caught up': 'Nasa saktong oras ang tanan',
            'COMPLETED': 'NAHUMAN NA',
            'Finished records': 'Nahuman nga mga rekord',
            'Search sow name, tag number, or activity type...': 'Pangita og ngalan sa anay, tag number, o klase sa buluhaton...',
            'No care activities scheduled yet': 'Wala pay naka-iskedyul nga buluhaton sa pag-atiman',
            'Schedule vaccinations, iron shots, or health checkups for your sows.': 'Pag-iskedyul og bakuna, iron shot, o pagsusi sa panglawas para sa imong mga anay.',
            '+ Schedule care activity': '+ Pag-iskedyul og buluhaton',

            // Schedule / Calendar Page
            '114-DAY SCHEDULE & FARM PLANNER': '114-KA-ADLAW NGA ISKEDYUL UG PLANNER SA UMAHAN',
            'Gestation & Farm Calendar': 'Kalendaryo sa Pagmabdos ug Umahan',
            'Browse expected farrowing dates, scheduled care, and add custom notes to any calendar date.': 'Tan-awa ang gipaabot nga petsa sa pagpanganak, pag-atiman, ug pagdugang og nota sa bisan unsang petsa.',
            'Today': 'Karon',
            'TODAY': 'KARON',
            'Farrowing': 'Pagpanganak',
            'Care': 'Pag-atiman',
            'Date Note': 'Nota sa Petsa',
            'No events or notes on this date.': 'Walay kalihokan o nota niining petsaha.',
            'Title (optional)': 'Titulo (opsyonal)',
            'e.g., Check heat, Feed delivery, Pen prep': 'pananglitan, Susiha ang pag-ulag, Paghatod sa feeds',
            'Note': 'Nota',
            'Write farm, breeding, or reminder notes for this date...': 'Pagsulat og nota para sa umahan, pagpaliwat, o pahinumdom niining petsaha...',
            'Save date note': 'I-save ang nota sa petsa',
        }
    };

    const map = dict[lang];
    if (!map) return;

    function translateDynamic(text) {
        if (map[text]) return map[text];

        // Case-insensitive lookup (handles CSS text-transform or uppercase labels)
        const upperKey = Object.keys(map).find(k => k.toLowerCase() === text.toLowerCase());
        if (upperKey) return map[upperKey];

        if (lang === 'tl') {
            if (/^Good morning,\s*(.+)$/i.test(text)) return text.replace(/^Good morning,/i, 'Magandang umaga,');
            if (/^Good afternoon,\s*(.+)$/i.test(text)) return text.replace(/^Good afternoon,/i, 'Magandang hapon,');
            if (/^Good evening,\s*(.+)$/i.test(text)) return text.replace(/^Good evening,/i, 'Magandang gabi,');
            if (/^(\d+)\s+days away$/i.test(text)) return text.replace(/(\d+)\s+days away/i, '$1 araw na lang');
            if (/^(\d+)\s+days left$/i.test(text)) return text.replace(/(\d+)\s+days left/i, '$1 araw ang natitira');
            if (/^Day\s+(\d+)\s+of\s+114$/i.test(text)) return text.replace(/^Day\s+(\d+)\s+of\s+114$/i, 'Araw $1 ng 114');
            if (/^(\d+)%\s+complete$/i.test(text)) return text.replace(/^(\d+)%\s+complete$/i, '$1% tapos na');
            if (/^Farrows\s+(.+)$/i.test(text)) return text.replace(/^Farrows\s+/i, 'Manganganak ');
            if (/^Added\s+(.+)$/i.test(text)) return text.replace(/^Added\s+/i, 'Idinagdag ');
            if (/^Tag\s+(.+)$/i.test(text)) return text.replace(/^Tag\s+/i, 'Tag #');
            if (/^Active\s*\((\d+)\)$/i.test(text)) return text.replace(/^Active/i, 'Aktibo');
            if (/^Archived\s*\((\d+)\)$/i.test(text)) return text.replace(/^Archived/i, 'Naka-archive');
            if (/^All\s*\((\d+)\)$/i.test(text)) return text.replace(/^All/i, 'Lahat');
            if (/^Gestating\s*\((\d+)\)$/i.test(text)) return text.replace(/^Gestating/i, 'Buntis');
            if (/^Due Soon\s*\((\d+)\)$/i.test(text)) return text.replace(/^Due Soon/i, 'Malapit na');
            if (/^Upcoming\s*\((\d+)\)$/i.test(text)) return text.replace(/^Upcoming/i, 'Paparating');
            if (/^Overdue\s*\((\d+)\)$/i.test(text)) return text.replace(/^Overdue/i, 'Lampas na');
            if (/^Completed\s*\((\d+)\)$/i.test(text)) return text.replace(/^Completed/i, 'Tapos na');
            if (/^Add note for\s+(.+)$/i.test(text)) return text.replace(/^Add note for\s+/i, 'Magdagdag ng tala para sa ');
            if (text.includes('Here is what needs your attention.')) {
                return text.replace('Here is what needs your attention.', 'Narito ang mga kailangan mong bigyang-pansin.');
            }
        }

        if (lang === 'ceb') {
            if (/^Good morning,\s*(.+)$/i.test(text)) return text.replace(/^Good morning,/i, 'Maayong buntag,');
            if (/^Good afternoon,\s*(.+)$/i.test(text)) return text.replace(/^Good afternoon,/i, 'Maayong hapon,');
            if (/^Good evening,\s*(.+)$/i.test(text)) return text.replace(/^Good evening,/i, 'Maayong gabii,');
            if (/^(\d+)\s+days away$/i.test(text)) return text.replace(/(\d+)\s+days away/i, '$1 ka adlaw na lang');
            if (/^(\d+)\s+days left$/i.test(text)) return text.replace(/(\d+)\s+days left/i, '$1 ka adlaw ang nabilin');
            if (/^Day\s+(\d+)\s+of\s+114$/i.test(text)) return text.replace(/^Day\s+(\d+)\s+of\s+114$/i, 'Adlaw $1 sa 114');
            if (/^(\d+)%\s+complete$/i.test(text)) return text.replace(/^(\d+)%\s+complete$/i, '$1% nahuman');
            if (/^Farrows\s+(.+)$/i.test(text)) return text.replace(/^Farrows\s+/i, 'Manganak ');
            if (/^Added\s+(.+)$/i.test(text)) return text.replace(/^Added\s+/i, 'Gidugang ');
            if (/^Tag\s+(.+)$/i.test(text)) return text.replace(/^Tag\s+/i, 'Tag #');
            if (/^Active\s*\((\d+)\)$/i.test(text)) return text.replace(/^Active/i, 'Aktibo');
            if (/^Archived\s*\((\d+)\)$/i.test(text)) return text.replace(/^Archived/i, 'Gi-archive');
            if (/^All\s*\((\d+)\)$/i.test(text)) return text.replace(/^All/i, 'Tanan');
            if (/^Gestating\s*\((\d+)\)$/i.test(text)) return text.replace(/^Gestating/i, 'Mabdos');
            if (/^Due Soon\s*\((\d+)\)$/i.test(text)) return text.replace(/^Due Soon/i, 'Hapit na');
            if (/^Upcoming\s*\((\d+)\)$/i.test(text)) return text.replace(/^Upcoming/i, 'Umaabot');
            if (/^Overdue\s*\((\d+)\)$/i.test(text)) return text.replace(/^Overdue/i, 'Lapas na');
            if (/^Completed\s*\((\d+)\)$/i.test(text)) return text.replace(/^Completed/i, 'Nahuman na');
            if (/^Add note for\s+(.+)$/i.test(text)) return text.replace(/^Add note for\s+/i, 'Pagdugang og nota para sa ');
            if (text.includes('Here is what needs your attention.')) {
                return text.replace('Here is what needs your attention.', 'Ania ang mga angay nimong hatagan og pagtagad.');
            }
        }

        return null;
    }

    function translateNode(root) {
        if (!root) return;
        const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null);
        let node;
        while ((node = walker.nextNode())) {
            const parentTag = node.parentElement ? node.parentElement.tagName : '';
            if (parentTag === 'SCRIPT' || parentTag === 'STYLE' || parentTag === 'TEXTAREA') continue;
            const raw = node.nodeValue;
            const trimmed = raw.trim();
            if (!trimmed) continue;
            const translated = translateDynamic(trimmed);
            if (translated && translated !== trimmed) {
                node.nodeValue = raw.replace(trimmed, translated);
            }
        }
    }

    function translateAttributes(root) {
        if (!root || !root.querySelectorAll) return;
        root.querySelectorAll('[placeholder], [title], [aria-label]').forEach(function (el) {
            ['placeholder', 'title', 'aria-label'].forEach(function (attr) {
                const val = el.getAttribute(attr);
                if (!val) return;
                const translated = translateDynamic(val.trim());
                if (translated && translated !== val.trim()) {
                    el.setAttribute(attr, translated);
                }
            });
        });
    }

    function runTranslation(root) {
        translateNode(root);
        translateAttributes(root);
    }

    function initObserver() {
        runTranslation(document.body);
        const observer = new MutationObserver(function (mutations) {
            mutations.forEach(function (m) {
                m.addedNodes.forEach(function (added) {
                    if (added.nodeType === Node.ELEMENT_NODE) {
                        runTranslation(added);
                    } else if (added.nodeType === Node.TEXT_NODE && added.parentElement) {
                        translateNode(added.parentElement);
                    }
                });
            });
        });
        observer.observe(document.body, { childList: true, subtree: true });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initObserver);
    } else {
        initObserver();
    }
})();