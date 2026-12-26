{{-- Анимированный боке-снегопад на фоне --}}
<canvas id="snowfall-canvas" class="snowfall-canvas" aria-hidden="true"></canvas>

{{-- Зимний пейзаж с мягким боке, заснеженными елями и сугробами --}}
<div class="winter-landscape" aria-hidden="true">
    <div class="winter-sunbeam"></div>

    {{-- Левые заснеженные ели в мягком расфокусе --}}
    <svg class="pine-cluster pine-cluster--left" viewBox="0 0 460 440" fill="none" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <filter id="pine-dof-near-l" x="-30%" y="-20%" width="160%" height="145%">
                <feGaussianBlur stdDeviation="5"/>
            </filter>
            <filter id="pine-dof-mid-l" x="-30%" y="-20%" width="160%" height="145%">
                <feGaussianBlur stdDeviation="6.5"/>
            </filter>
            <filter id="pine-dof-far-l" x="-30%" y="-20%" width="160%" height="145%">
                <feGaussianBlur stdDeviation="8.5"/>
            </filter>
        </defs>

        {{-- Дальние силуэты елей --}}
        <g filter="url(#pine-dof-far-l)" opacity="0.48">
            <path d="M332 195 L368 278 H348 L382 355 H282 L316 278 H296 Z" fill="#C6D6F2"/>
            <path d="M268 158 L308 248 H286 L326 340 H210 L250 248 H228 Z" fill="#BED0EF"/>
        </g>

        {{-- Средняя ель --}}
        <g filter="url(#pine-dof-mid-l)" opacity="0.62">
            <path d="M188 122 L236 218 H210 L258 308 H222 L272 405 H104 L154 308 H118 L166 218 H140 Z" fill="#B6C9EC"/>
            <path d="M188 122 L214 172 C198 180 178 180 162 172 Z" fill="#F6FAFF"/>
            <path d="M188 192 L232 222 C202 232 174 232 144 222 Z" fill="#EFF5FF"/>
            <path d="M188 268 L248 308 C210 320 166 320 128 308 Z" fill="#EBF3FF"/>
        </g>

        {{-- Ближняя крупная ель слева --}}
        <g filter="url(#pine-dof-near-l)" opacity="0.72">
            <path d="M74 42 L134 156 H102 L160 256 H118 L184 378 H-36 L30 256 H-12 L46 156 H14 Z" fill="#AAC0E8"/>
            <path d="M74 42 L106 102 C86 112 62 112 42 102 Z" fill="#F8FBFF"/>
            <path d="M74 126 L130 162 C94 174 54 174 18 162 Z" fill="#F2F7FF"/>
            <path d="M74 214 L152 260 C102 276 46 276 -4 260 Z" fill="#EDF4FF"/>
            <path d="M74 302 L172 356 C110 374 38 374 -24 356 Z" fill="#E8F1FF"/>
        </g>
    </svg>

    {{-- Правые заснеженные ели в мягком расфокусе --}}
    <svg class="pine-cluster pine-cluster--right" viewBox="0 0 460 440" fill="none" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <filter id="pine-dof-near-r" x="-30%" y="-20%" width="160%" height="145%">
                <feGaussianBlur stdDeviation="5"/>
            </filter>
            <filter id="pine-dof-mid-r" x="-30%" y="-20%" width="160%" height="145%">
                <feGaussianBlur stdDeviation="6.5"/>
            </filter>
            <filter id="pine-dof-far-r" x="-30%" y="-20%" width="160%" height="145%">
                <feGaussianBlur stdDeviation="8.5"/>
            </filter>
        </defs>

        {{-- Дальние силуэты елей --}}
        <g filter="url(#pine-dof-far-r)" opacity="0.46">
            <path d="M126 205 L162 288 H142 L176 365 H76 L110 288 H90 Z" fill="#C7D7F3"/>
            <path d="M196 168 L236 258 H214 L254 348 H138 L178 258 H156 Z" fill="#BFD1F0"/>
        </g>

        {{-- Средняя ель --}}
        <g filter="url(#pine-dof-mid-r)" opacity="0.6">
            <path d="M276 132 L324 226 H298 L346 316 H310 L360 410 H192 L242 316 H206 L254 226 H228 Z" fill="#B8CBEB"/>
            <path d="M276 132 L302 182 C286 190 266 190 250 182 Z" fill="#F6FAFF"/>
            <path d="M276 202 L320 232 C290 242 262 242 232 232 Z" fill="#EFF5FF"/>
        </g>

        {{-- Ближняя крупная ель справа --}}
        <g filter="url(#pine-dof-near-r)" opacity="0.72">
            <path d="M388 58 L448 170 H416 L474 268 H432 L498 388 H278 L344 268 H302 L360 170 H328 Z" fill="#ACC2E9"/>
            <path d="M388 58 L420 116 C400 126 376 126 356 116 Z" fill="#F9FCFF"/>
            <path d="M388 142 L444 176 C408 188 368 188 332 176 Z" fill="#F2F7FF"/>
            <path d="M388 228 L466 274 C416 290 360 290 310 274 Z" fill="#EDF4FF"/>
        </g>
    </svg>

    {{-- Мягкие холмы и заснеженный передний план с кочками снега --}}
    <svg class="snow-drifts" viewBox="0 0 1440 320" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <linearGradient id="drift-hill-left" x1="280" y1="40" x2="360" y2="320" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#FFFFFF" stop-opacity="0.96"/>
                <stop offset="45%" stop-color="#EEF4FF" stop-opacity="0.94"/>
                <stop offset="100%" stop-color="#DCE8FC" stop-opacity="0.96"/>
            </linearGradient>
            <linearGradient id="drift-hill-right" x1="1160" y1="60" x2="1080" y2="320" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#FFFFFF" stop-opacity="0.96"/>
                <stop offset="50%" stop-color="#EFF5FF" stop-opacity="0.92"/>
                <stop offset="100%" stop-color="#DCE7FB" stop-opacity="0.95"/>
            </linearGradient>
            <linearGradient id="drift-ground" x1="720" y1="165" x2="720" y2="320" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#FBFDFF"/>
                <stop offset="55%" stop-color="#F1F6FF"/>
                <stop offset="100%" stop-color="#E2ECFD"/>
            </linearGradient>
            <filter id="snow-clump-soft" x="-20%" y="-20%" width="140%" height="140%">
                <feGaussianBlur stdDeviation="2.2"/>
            </filter>
        </defs>

        {{-- Левый и правый пологие сугробы, образующие долину по центру --}}
        <path d="M0 78 C175 48, 355 128, 620 198 C820 248, 1080 218, 1440 164 L1440 320 L0 320 Z" fill="url(#drift-hill-left)"/>
        <path d="M0 184 C260 198, 520 228, 760 202 C1020 174, 1210 88, 1440 96 L1440 320 L0 320 Z" fill="url(#drift-hill-right)"/>

        {{-- Передний снежный покров --}}
        <path d="M0 220 C240 196, 480 242, 720 232 C960 222, 1200 192, 1440 214 L1440 320 L0 320 Z" fill="url(#drift-ground)"/>

        {{-- Мягкие комочки снега на переднем плане --}}
        <g filter="url(#snow-clump-soft)" opacity="0.88">
            <ellipse cx="220" cy="272" rx="46" ry="18" fill="#E3EDFD"/>
            <ellipse cx="222" cy="268" rx="34" ry="13" fill="#FFFFFF"/>

            <ellipse cx="1068" cy="252" rx="68" ry="22" fill="#E0EBFC"/>
            <ellipse cx="1064" cy="246" rx="50" ry="15" fill="#F9FCFF"/>

            <ellipse cx="1312" cy="278" rx="32" ry="13" fill="#DFEAFB"/>
            <ellipse cx="1310" cy="274" rx="22" ry="9" fill="#FFFFFF"/>

            <ellipse cx="870" cy="296" rx="22" ry="8" fill="#DCE8FB"/>
            <ellipse cx="869" cy="294" rx="15" ry="5" fill="#FFFFFF"/>
        </g>
    </svg>

    <div class="snow-foreground-glow"></div>
</div>
