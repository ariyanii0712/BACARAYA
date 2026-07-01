<?php
// Modern responsive multi-column footer for visitor dashboard
?>
<footer class="vu-footer-container">
    <div class="vu-footer-grid">
        <!-- Column 1: About the Library -->
        <div class="vu-footer-col">
            <h3>BACARAYA</h3>
            <p>Portal Perpustakaan Digital BACARAYA FISIP Universitas Airlangga. Kami berkomitmen untuk menyediakan akses literasi dan referensi ilmiah berkualitas demi mendukung pembelajaran seluruh sivitas akademika.</p>
            <div class="vu-footer-socials">
                <a href="https://www.instagram.com/fisip_unair/" target="_blank" rel="noopener noreferrer" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a>
                <a href="https://www.youtube.com/@fisipunair1325" target="_blank" rel="noopener noreferrer" aria-label="Youtube"><i class="fa-brands fa-youtube"></i></a>
            </div>
        </div>

        <!-- Column 2: Contact Info -->
        <div class="vu-footer-col">
            <h3>Hubungi Kami</h3>
            <ul class="vu-footer-contact-list">
                <li>
                    <i class="fa-solid fa-location-dot"></i>
                    <div>
                        <strong>Kampus B UNAIR</strong><br>
                        Jl. Airlangga 4-6, Surabaya.<br>
                        Gedung A FISIP UNAIR lantai 2.
                    </div>
                </li>
                <li>
                    <i class="fa-solid fa-phone"></i>
                    <div>
                        <strong>Telepon:</strong><br>
                        +6281717397392
                    </div>
                </li>
                <li>
                    <i class="fa-solid fa-envelope"></i>
                    <div>
                        <strong>Email:</strong><br>
                        <a href="mailto:bacarayalibrary@fisip.unair.ac.id" style="color: #cbd5e1; text-decoration: none;">bacarayalibrary@fisip.unair.ac.id</a>
                    </div>
                </li>
            </ul>
        </div>


        <!-- Column 4: Operational Hours -->
        <div class="vu-footer-col">
            <h3>Jam Layanan</h3>
            <p style="margin-bottom: 0.5rem;"><strong>Senin - Jumat:</strong><br>08.00 - 21.00 WIB</p>
            <p><strong>Sabtu - Minggu:</strong><br>08.00 - 15.00 WIB</p>
        </div>
    </div>

    <!-- Bottom Copyright Bar -->
    <div class="vu-footer-bottom">
        <p style="margin: 0;">&copy; <?= date('Y') ?> <?= htmlspecialchars(LIBRARY_NAME) ?> Digital Library. All Rights Reserved.</p>
    </div>
</footer>
