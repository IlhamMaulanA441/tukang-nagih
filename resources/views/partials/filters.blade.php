{{-- Filter SVG untuk efek tinta: garis bergoyang & cap berbintik. Dipasang sekali per halaman. --}}
<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false">
    <filter id="goyang" x="-5%" y="-5%" width="110%" height="110%">
        <feTurbulence type="fractalNoise" baseFrequency="0.035" numOctaves="2" seed="3" result="n" />
        <feDisplacementMap in="SourceGraphic" in2="n" scale="3.5" />
    </filter>
    <filter id="cap-tinta" x="-5%" y="-5%" width="110%" height="110%">
        <feTurbulence type="fractalNoise" baseFrequency="0.8" numOctaves="2" seed="7" result="bintik" />
        <feColorMatrix in="bintik" type="matrix" values="0 0 0 0 0  0 0 0 0 0  0 0 0 0 0  0 0 0 -9 5.4" result="lubang" />
        <feComposite in="SourceGraphic" in2="lubang" operator="in" />
    </filter>
</svg>
