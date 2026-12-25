<?php if ($chip_allow_instruction) { ?>
<h2><?php echo $text_instruction; ?></h2>
<div class="well well-sm">
    <p><?php echo $chip_instruction; ?></p>
</div>
<?php } ?>
<div class="buttons">
    <div class="pull-right">
        <a href="<?php echo htmlspecialchars((string) $button_continue_action, ENT_QUOTES, 'UTF-8'); ?>" id="button-chip-continue" class="btn btn-primary"><?php echo $button_continue; ?></a>
    </div>
</div>
