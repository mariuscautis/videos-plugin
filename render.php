<?php
/**
 * Front-end render template.
 * Variables injected by vbp_render():
 *   $uid, $num, $bg, $width,
 *   $v1_img, $v1_embed, $v1_desc,
 *   $v2_img, $v2_embed, $v2_desc,
 *   $play_icon
 */
if ( ! defined( 'ABSPATH' ) ) exit;
?>
<section
    class="vbp-section vbp-videos-<?php echo esc_attr( $num ); ?> vbp-width-<?php echo esc_attr( $width ); ?>"
    style="background-color:<?php echo esc_attr( $bg ); ?>;"
    id="<?php echo esc_attr( $uid ); ?>"
>
    <div class="vbp-container">
        <div class="vbp-grid vbp-count-<?php echo esc_attr( $num ); ?>">

            <!-- Video 1 -->
            <div class="vbp-item">
                <div class="vbp-wallpaper" tabindex="0" role="button" aria-label="Play video" data-vbp-popup="<?php echo esc_attr( $uid ); ?>-p1">
                    <?php if ( $v1_img ) : ?>
                        <img src="<?php echo esc_url( $v1_img ); ?>" alt="" class="vbp-thumb" />
                    <?php else : ?>
                        <div class="vbp-thumb-placeholder"></div>
                    <?php endif; ?>
                    <span class="vbp-play-btn">
                        <img src="<?php echo esc_url( $play_icon ); ?>" alt="Play" />
                    </span>
                </div>
                <?php if ( $v1_desc ) : ?>
                    <p class="vbp-desc vbp-desc--1"><?php echo wp_kses_post( $v1_desc ); ?></p>
                <?php endif; ?>

                <div class="vbp-popup" id="<?php echo esc_attr( $uid ); ?>-p1" role="dialog" aria-modal="true" aria-hidden="true" aria-label="Video player">
                    <div class="vbp-popup-inner">
                        <button class="vbp-close" aria-label="Close">&times;</button>
                        <div class="vbp-video-wrap"><?php echo $v1_embed; ?></div>
                    </div>
                </div>
            </div>

            <?php if ( $num === 'two' ) : ?>
            <!-- Video 2 -->
            <div class="vbp-item">
                <div class="vbp-wallpaper" tabindex="0" role="button" aria-label="Play video" data-vbp-popup="<?php echo esc_attr( $uid ); ?>-p2">
                    <?php if ( $v2_img ) : ?>
                        <img src="<?php echo esc_url( $v2_img ); ?>" alt="" class="vbp-thumb" />
                    <?php else : ?>
                        <div class="vbp-thumb-placeholder"></div>
                    <?php endif; ?>
                    <span class="vbp-play-btn">
                        <img src="<?php echo esc_url( $play_icon ); ?>" alt="Play" />
                    </span>
                </div>
                <?php if ( $v2_desc ) : ?>
                    <p class="vbp-desc vbp-desc--2"><?php echo wp_kses_post( $v2_desc ); ?></p>
                <?php endif; ?>

                <div class="vbp-popup" id="<?php echo esc_attr( $uid ); ?>-p2" role="dialog" aria-modal="true" aria-hidden="true" aria-label="Video player">
                    <div class="vbp-popup-inner">
                        <button class="vbp-close" aria-label="Close">&times;</button>
                        <div class="vbp-video-wrap"><?php echo $v2_embed; ?></div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

        </div>
    </div>
</section>

<script>
(function(){
    var uid = '<?php echo esc_js( $uid ); ?>';
    function init(){
        var section = document.getElementById(uid);
        if(!section || section.dataset.vbpInit) return;
        section.dataset.vbpInit='1';

        function open(popup){
            // Restore iframe src (was blanked on close) so video loads fresh
            popup.querySelectorAll('iframe[data-vbp-src]').forEach(function(f){
                f.src=f.getAttribute('data-vbp-src');
            });
            popup.style.display='flex';
            requestAnimationFrame(function(){popup.classList.add('vbp-popup--open');});
            popup.setAttribute('aria-hidden','false');
            document.body.classList.add('vbp-noscroll');
            var btn=popup.querySelector('.vbp-close');
            if(btn) setTimeout(function(){btn.focus();},300);
        }
        function close(popup){
            popup.classList.remove('vbp-popup--open');
            popup.setAttribute('aria-hidden','true');
            document.body.classList.remove('vbp-noscroll');
            // Blank iframe src to stop playback — store original in data attr for re-open
            popup.querySelectorAll('iframe').forEach(function(f){
                if(!f.getAttribute('data-vbp-src'))f.setAttribute('data-vbp-src',f.src);
                f.src='';
            });
            popup.querySelectorAll('video').forEach(function(v){v.pause();});
            setTimeout(function(){popup.style.display='';},320);
        }

        section.querySelectorAll('[data-vbp-popup]').forEach(function(trigger){
            var popup=document.getElementById(trigger.getAttribute('data-vbp-popup'));
            if(!popup) return;
            var inner=popup.querySelector('.vbp-popup-inner');
            trigger.addEventListener('click',function(e){e.stopPropagation();open(popup);});
            trigger.addEventListener('keydown',function(e){if(e.key==='Enter'||e.key===' '){e.preventDefault();open(popup);}});
            popup.querySelector('.vbp-close').addEventListener('click',function(e){e.stopPropagation();close(popup);});
            // Close when clicking the backdrop — anywhere outside the inner box
            popup.addEventListener('click',function(e){
                if(inner && !inner.contains(e.target))close(popup);
            });
        });
    }

    document.addEventListener('keydown',function(e){
        if(e.key==='Escape'){
            document.querySelectorAll('.vbp-popup.vbp-popup--open').forEach(function(p){
                p.classList.remove('vbp-popup--open');
                p.setAttribute('aria-hidden','true');
                document.body.classList.remove('vbp-noscroll');
                p.querySelectorAll('iframe').forEach(function(f){
                    if(!f.getAttribute('data-vbp-src'))f.setAttribute('data-vbp-src',f.src);
                    f.src='';
                });
                p.querySelectorAll('video').forEach(function(v){v.pause();});
                setTimeout(function(){p.style.display='';},320);
            });
        }
    });

    if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',init);}else{init();}
})();
</script>
