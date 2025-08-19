<div class="wrap">
    <?php 
        $current_language = defined('ICL_LANGUAGE_CODE') ? ICL_LANGUAGE_CODE : 'default'; 
        $plugin_label = ($current_language == 'fr') ? "Gestionnaire du site d'emploi WP" : 'WP Job Board Manager';
        $employer_label = ($current_language == 'fr') ? 'Employeur' : 'Employer';
        $subscriber_label =($current_language == 'fr') ? 'Abonné' : 'Subscriber';
    ?>

    <h1><?php _e($plugin_label, 'wp-job-board-manager'); ?></h1>


    <h2 class="nav-tab-wrapper">

        <a href="#" class="nav-tab nav-tab-active" data-tab="employer-tab"><?php _e($employer_label, 'wp-job-board-manager'); ?></a>

        <a href="#" class="nav-tab" data-tab="subscriber-tab"><?php _e($subscriber_label, 'wp-job-board-manager'); ?></a>

    </h2>



    <div id="employer-tab" class="tab-content">

        <?php include('employer-page.php'); ?>

    </div>



    <div id="subscriber-tab" class="tab-content" style="display:none;">

        <?php include('subscriber-page.php'); ?>

    </div>

</div>



<script>

    document.addEventListener('DOMContentLoaded', function() {

        var tabs = document.querySelectorAll('.nav-tab');



        tabs.forEach(function(tab) {

            tab.addEventListener('click', function(event) {

                event.preventDefault();



                // Toggle active tab

                tabs.forEach(function(t) {

                    t.classList.remove('nav-tab-active');

                });

                this.classList.add('nav-tab-active');



                // Toggle content

                var tabId = this.getAttribute('data-tab');

                var contentTabs = document.querySelectorAll('.tab-content');

                contentTabs.forEach(function(ct) {

                    ct.style.display = 'none';

                });

                document.getElementById(tabId).style.display = 'block';

            });

        });

    });

</script>