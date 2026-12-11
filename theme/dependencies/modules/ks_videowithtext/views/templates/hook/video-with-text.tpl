{**
 * KS Video with text: renders each active block matching the current hook and page (homepage,
 * product, category, CMS, or all pages) in a responsive two-column layout with an uploaded
 * MP4/WebM or YouTube/Vimeo video. Blocks are managed in Modules > KS Video with text > Configure;
 * styled in assets/css/video-with-text.css. A child theme can replace this markup with
 * modules/ks_videowithtext/views/templates/hook/video-with-text.tpl.
 *}
{if !empty($ks_video_with_text_blocks)}
  {$play_label = {l s='Play video' d='Shop.Theme.Global'}}
  {$pause_label = {l s='Pause video' d='Shop.Theme.Global'}}

  {foreach $ks_video_with_text_blocks as $section}
    {$style = "--pt: `$section.padding_top`em; --pb: `$section.padding_bottom`em; --mobile-text-alignment: `$section.mobile_text_alignment`; --desktop-text-alignment: `$section.desktop_text_alignment`;"}
    {if $section.custom_colors}
      {$style = "`$style` --color-background: `$section.background_color`; --color-text: `$section.text_color`; --color-accent: `$section.accent_color`;"}
    {/if}
    {$video_ratio = $section.video_ratio}
    {$video_title = $section.video_alt|default:$play_label}

    {capture assign='video_element'}
      {if $section.source == 'uploaded' && $section.video_url}
        <video
          class="video-media-video"
          playsinline
          preload="{if $section.defer_video}auto{else}metadata{/if}"
          {if $section.defer_video || $section.autoplay}autoplay{/if}
          {if $section.muted}muted{/if}
          {if $section.loop}loop{/if}
          {if $section.show_controls}controls{/if}
          {if $section.poster}poster="{$section.poster.src}"{/if}
          {if $section.video_alt}aria-label="{$section.video_alt}"{/if}
        >
          <source src="{$section.video_url}" type="{$section.video_mime}">
        </video>
      {elseif $section.source == 'url' && $section.embed_url}
        <iframe
          class="video-media-video"
          src="{$section.embed_url}"
          title="{$video_title}"
          loading="lazy"
          allow="autoplay; encrypted-media; picture-in-picture"
          allowfullscreen
        ></iframe>
      {/if}
    {/capture}

    <section
      class="video-with-text section-spacing{if $section.surface_background} video-with-text-surface{/if}"
      data-mobile-video-position="{$section.mobile_video_position}"
      data-desktop-video-position="{$section.desktop_video_position}"
      data-mobile-text-alignment="{$section.mobile_text_alignment}"
      data-desktop-text-alignment="{$section.desktop_text_alignment}"
      style="{$style}"
    >
      <div class="container">
        <div
          class="video-with-text-layout"
          style="--mobile-gap: {$section.mobile_gap}em; --desktop-gap: {$section.desktop_gap}em;"
        >
          <div class="video-with-text-media{if $video_ratio != 'adapt'} aspect-ratio aspect-ratio-{$video_ratio}{/if}">
            <div class="video-media" style="--video-aspect-ratio: {$section.display_aspect_ratio};">
              {if $section.has_video && $section.defer_video}
                <ks-deferred-video
                  class="video-media-deferred"
                  {if $section.autoplay}autoplay{/if}
                >
                  <button
                    class="video-media-poster"
                    type="button"
                    aria-label="{if $section.video_alt}{$play_label}: {$section.video_alt}{else}{$play_label}{/if}"
                    data-deferred-video-button
                  >
                    {if $section.poster}
                      <img
                        class="video-media-poster-image"
                        src="{$section.poster.src}"
                        srcset="{$section.poster.srcset}"
                        sizes="(min-width: 1200px) 50vw, 100vw"
                        width="{$section.poster.width}"
                        height="{$section.poster.height}"
                        alt=""
                        loading="lazy"
                        decoding="async"
                      >
                    {else}
                      <span class="video-media-poster-placeholder" aria-hidden="true"></span>
                    {/if}
                    <span class="video-play-button" aria-hidden="true">
                      {include file='_partials/svg-icon.tpl' icon='play' size=28}
                    </span>
                  </button>

                  <template>{$video_element nofilter}</template>

                  {if $section.show_toggle}
                    <button
                      class="icon-button video-media-toggle"
                      type="button"
                      aria-label="{$pause_label}"
                      data-video-toggle
                      data-play-label="{$play_label}"
                      data-pause-label="{$pause_label}"
                      hidden
                    >
                      {include file='_partials/svg-icon.tpl' icon='pause' size=20}
                      {include file='_partials/svg-icon.tpl' icon='play' size=20}
                    </button>
                  {/if}
                </ks-deferred-video>
              {elseif $section.has_video}
                <div class="video-media-frame">
                  {$video_element nofilter}
                </div>
              {else}
                <div class="video-media-placeholder" aria-hidden="true">
                  {if $section.poster}
                    <img
                      class="video-media-poster-image"
                      src="{$section.poster.src}"
                      srcset="{$section.poster.srcset}"
                      sizes="(min-width: 1200px) 50vw, 100vw"
                      width="{$section.poster.width}"
                      height="{$section.poster.height}"
                      alt=""
                      loading="lazy"
                      decoding="async"
                    >
                  {/if}
                  <span class="video-play-button">
                    {include file='_partials/svg-icon.tpl' icon='play' size=28}
                  </span>
                </div>
              {/if}
            </div>
          </div>

          <div class="video-with-text-content">
            {if $section.subheading}
              <p class="video-with-text-subheading">{$section.subheading}</p>
            {/if}

            {if $section.heading}
              <h2 class="video-with-text-heading">{$section.heading}</h2>
            {/if}

            {if $section.text}
              <div class="video-with-text-text rte">{$section.text nofilter}</div>
            {/if}

            {if $section.buttons}
              <div class="video-with-text-buttons">
                {foreach $section.buttons as $button}
                  <a class="video-with-text-button btn {$button.style}" href="{$button.link}">{$button.label}</a>
                {/foreach}
              </div>
            {/if}
          </div>
        </div>
      </div>
    </section>
  {/foreach}
{/if}
