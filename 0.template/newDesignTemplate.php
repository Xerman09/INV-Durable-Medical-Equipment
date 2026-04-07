    <div class="dashboard-container" id="dashboardContainer">
        <div class="mobile-overlay" id="mobileOverlay"></div>
        <?= sidebar('doctor') ?>
        <?= navbar() ?>
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">DOCTOR LIST</h1>
            </div>
            <div>
                <div class="add-search">
                    <?= submit_button('', 'ADD DOCTOR', "openModal('add-doctor')") ?>
                    <div class="search-container">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" class="search-input" id="searchBar"
                            placeholder="Search for a doctor's information..." onkeyup="filter()">
                    </div>
                </div>

                <div class="container-footer">

                </div>
            </div>
        </main>
    </div>