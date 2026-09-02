<?php /* Decorative animated network diagram — TrainLink connection concept. */ ?>
<svg class="tl-network" viewBox="0 0 560 470" role="img" aria-label="Diagram: TrainLink connecting students, universities, academic supervisors, training entities and training supervisors">
    <defs>
        <linearGradient id="tlHubGrad" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" stop-color="#22597a"/>
            <stop offset="1" stop-color="#1C4A64"/>
        </linearGradient>
        <filter id="tlSoft" x="-40%" y="-40%" width="180%" height="180%">
            <feDropShadow dx="0" dy="10" stdDeviation="12" flood-color="#0e2d3f" flood-opacity="0.18"/>
        </filter>
    </defs>

    <g fill="none">
        <line class="tl-net-line"                    x1="280" y1="235" x2="280" y2="70"/>
        <line class="tl-net-line tl-net-line--slow"  x1="280" y1="235" x2="470" y2="150"/>
        <line class="tl-net-line"                    x1="280" y1="235" x2="410" y2="405"/>
        <line class="tl-net-line tl-net-line--slow"  x1="280" y1="235" x2="150" y2="405"/>
        <line class="tl-net-line"                    x1="280" y1="235" x2="90"  y2="150"/>
    </g>

    <circle class="tl-net-pulse" cx="280" cy="150" r="4"/>
    <circle class="tl-net-pulse" cx="375" cy="192" r="4"/>
    <circle class="tl-net-pulse" cx="345" cy="320" r="4"/>
    <circle class="tl-net-pulse" cx="215" cy="320" r="4"/>

    <g filter="url(#tlSoft)" font-family="Inter, 'Segoe UI', sans-serif" font-weight="800" font-size="20" fill="#1C4A64" text-anchor="middle">
        <g transform="translate(280,70)"><circle class="tl-net-node" r="30"/><text y="7">S</text></g>
        <g transform="translate(470,150)"><circle class="tl-net-node" r="30"/><text y="7">U</text></g>
        <g transform="translate(410,405)"><circle class="tl-net-node" r="30"/><text y="7">TS</text></g>
        <g transform="translate(150,405)"><circle class="tl-net-node" r="30"/><text y="7">TE</text></g>
        <g transform="translate(90,150)"><circle class="tl-net-node" r="30"/><text y="7">AS</text></g>
    </g>

    <g text-anchor="middle" font-family="Inter, 'Segoe UI', sans-serif" font-size="12.5" font-weight="600" fill="#123141">
        <text x="280" y="24">Student</text>
        <text x="470" y="200">University</text>
        <text x="410" y="455">Training Supervisor</text>
        <text x="150" y="455">Training Entity</text>
        <text x="90"  y="200">Academic Supervisor</text>
    </g>

    <g filter="url(#tlSoft)" transform="translate(280,235)">
        <circle r="52" fill="url(#tlHubGrad)"/>
        <circle r="52" fill="none" stroke="#60A7D3" stroke-opacity="0.5" stroke-width="2"/>
        <text text-anchor="middle" y="-1" font-size="14" fill="#ffffff" font-weight="700" font-family="Inter, 'Segoe UI', sans-serif">Train</text>
        <text text-anchor="middle" y="16" font-size="14" fill="#9fd0e8" font-weight="700" font-family="Inter, 'Segoe UI', sans-serif">Link</text>
    </g>
</svg>
