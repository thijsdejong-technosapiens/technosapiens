<?php

use TechnoSapiens\Core\GradientBandsComponent;
use TechnoSapiens\Core\PreviewNotificationComponent;
use TechnoSapiens\SectionBackground;
use TechnoSapiens\SectionChatForm;
use TechnoSapiens\SectionMargins;
use TechnoSapiens\SectionReferencePartial;
use TechnoSapiens\SectionTitleHeading;
use TechnoSapiens\SectionVignet;
use TechnoSapiens\Theme;

$sectionChatForm = SectionChatForm::getInstance();
$sectionTitle = $sectionChatForm->getSectionTitle();
$titleHeadingTag = SectionTitleHeading::getTag();
$titleHeadingSize = SectionTitleHeading::getSize();
$greeting = $sectionChatForm->getGreeting();
$formId = $sectionChatForm->getValidatedGravityFormId();
$topics = $sectionChatForm->getTopics();
$isEditor = is_admin();
$hasContent = $sectionTitle || $greeting || $formId || ($isEditor && get_field('gravity_form_id'));

$containerClasses = SectionReferencePartial::getContainerClasses('section-chat-form', $block ?? []);
$anchorId = SectionReferencePartial::getAnchorId($block ?? []);
$marginTop = SectionMargins::getMarginTop();
$marginBottom = SectionMargins::getMarginBottom();
$vignetTop = SectionVignet::getVignetTop();
$vignetBottom = SectionVignet::getVignetBottom();
$backgroundType = SectionBackground::getBackgroundType();
$backgroundColor = SectionBackground::getBackgroundColor();
$backgroundBandsAxis = SectionBackground::getBackgroundBandsAxis();
$backgroundBandsAnimDir = SectionBackground::getBackgroundBandsAnimDir();
$backgroundBandsSize = SectionBackground::getBackgroundBandsSize();
$cardBandsWaitFor = $backgroundType === 'bands' ? '.section-background .gradient-bands' : '';

$hintId = 'section-chat-form-hint-' . ($formId ?: 'empty');
$micLiveId = 'section-chat-form-mic-' . ($formId ?: 'empty');
$aiStarsUrl = get_stylesheet_directory_uri() . '/images/web/icon-ai-stars.svg';
$topicStarUrl = get_stylesheet_directory_uri() . '/images/web/icon-ai-star.svg';
$sendIconUrl = get_stylesheet_directory_uri() . '/images/web/icon-chat-send.svg';
?>

<?php if ($hasContent) : ?>
    <div class="<?php echo esc_attr(implode(' ', $containerClasses)); ?>"<?php if ($anchorId) : ?> id="<?php echo esc_attr($anchorId); ?>"<?php endif; ?><?php if ($marginTop) : ?> data-pt="<?php echo esc_attr($marginTop); ?>"<?php endif; ?><?php if ($marginBottom) : ?> data-pb="<?php echo esc_attr($marginBottom); ?>"<?php endif; ?><?php if ($vignetTop) : ?> data-vignet-top="<?php echo esc_attr($vignetTop); ?>"<?php endif; ?><?php if ($vignetBottom) : ?> data-vignet-bottom="<?php echo esc_attr($vignetBottom); ?>"<?php endif; ?><?php if ($backgroundType) : ?> data-bg="<?php echo esc_attr($backgroundType); ?>"<?php endif; ?><?php if ($backgroundColor) : ?> data-bg-color="<?php echo esc_attr($backgroundColor); ?>"<?php endif; ?> data-send-icon="<?php echo esc_url($sendIconUrl); ?>">

        <?php if ($backgroundType === 'bands') : ?>
            <div class="section-background">
                <?php echo GradientBandsComponent::render([
                    'bandSize' => $backgroundBandsSize ?: 'medium',
                    'axis' => $backgroundBandsAxis ?: 'vertical',
                    'staggerMode' => $backgroundBandsAnimDir ?: 'start',
                ]); ?>
            </div>
        <?php endif; ?>

        <div class="container section-chat-form__container">
            <?php if ($sectionTitle) : ?>
                <<?php echo esc_attr($titleHeadingTag); ?> class="section-chat-form__title <?php echo esc_attr($titleHeadingSize); ?>">
                    <?php echo wp_kses_post($sectionTitle); ?>
                </<?php echo esc_attr($titleHeadingTag); ?>>
            <?php endif; ?>

            <?php if ($formId) : ?>
                <div class="section-chat-form__card-wrap">
                    <div class="section-chat-form__card">
                        <span class="section-chat-form__card-line section-chat-form__card-line--pink" aria-hidden="true"></span>
                        <span class="section-chat-form__card-line section-chat-form__card-line--white" aria-hidden="true"></span>

                        <div class="section-chat-form__card-media">
                            <div class="section-chat-form__card-background">
                                <?php echo GradientBandsComponent::render([
                                    'bandSize' => 'small',
                                    'axis' => 'horizontal',
                                    'staggerMode' => 'center',
                                    'delay' => 0,
                                    'waitFor' => $cardBandsWaitFor,
                                    'class' => 'section-chat-form__card-bands',
                                ]); ?>
                            </div>
                        </div>

                        <div class="section-chat-form__card-body">
                            <?php if ($greeting) : ?>
                                <div class="section-chat-form__greeting">
                                    <img class="section-chat-form__greeting-stars"
                                         src="<?php echo esc_url($aiStarsUrl); ?>"
                                         width="54"
                                         height="60"
                                         alt=""
                                         aria-hidden="true"
                                         decoding="async">
                                    <p class="section-chat-form__greeting-text"><?php echo wp_kses_post($greeting); ?></p>
                                </div>
                            <?php endif; ?>

                            <div class="section-chat-form__transcript"
                                 data-transcript
                                 aria-live="polite"
                                 hidden></div>

                            <div class="section-chat-form__composer">
                                <div class="section-chat-form__form">
                                    <?php gravity_form($formId, false, false, false, null, true); ?>
                                </div>

                                <button type="button"
                                        class="section-chat-form__mic"
                                        aria-label="<?php echo esc_attr__('Dictate your message', Theme::TEXT_DOMAIN); ?>"
                                        aria-pressed="false"
                                        aria-controls="<?php echo esc_attr($micLiveId); ?>"
                                        hidden>
                                    <svg class="section-chat-form__mic-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                        <path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z"/>
                                        <path d="M19 10v2a7 7 0 0 1-14 0v-2"/>
                                        <line x1="12" y1="19" x2="12" y2="23"/>
                                        <line x1="8" y1="23" x2="16" y2="23"/>
                                    </svg>
                                </button>

                                <button type="button"
                                        class="section-chat-form__skip"
                                        data-skip-phone
                                        hidden>
                                    <?php echo esc_html__('Liever niet', Theme::TEXT_DOMAIN); ?>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if (!empty($topics)) : ?>
                    <div class="section-chat-form__topics" role="group" aria-label="<?php echo esc_attr__('Suggestions', Theme::TEXT_DOMAIN); ?>">
                        <?php foreach ($topics as $topic) : ?>
                            <button type="button"
                                    class="section-chat-form__topic"
                                    data-topic-slug="<?php echo esc_attr($topic['slug']); ?>"
                                    data-topic-label="<?php echo esc_attr($topic['label']); ?>"
                                    aria-pressed="false">
                                <img class="section-chat-form__topic-icon"
                                     src="<?php echo esc_url($topicStarUrl); ?>"
                                     width="20"
                                     height="20"
                                     alt=""
                                     aria-hidden="true"
                                     decoding="async">
                                <span class="section-chat-form__topic-label"><?php echo esc_html($topic['label']); ?></span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <p id="<?php echo esc_attr($hintId); ?>" class="section-chat-form__hint" hidden>
                    <?php echo esc_html__('Beantwoord de vraag in het chatvenster om verder te gaan.', Theme::TEXT_DOMAIN); ?>
                </p>

                <div id="<?php echo esc_attr($micLiveId); ?>" class="ts-sr-only" aria-live="polite"></div>
            <?php elseif ($isEditor) : ?>
                <?php echo PreviewNotificationComponent::getNotificationHtml(
                    __('Chat form', Theme::TEXT_DOMAIN),
                    __('Select a form', Theme::TEXT_DOMAIN),
                    'warning'
                ); ?>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>
