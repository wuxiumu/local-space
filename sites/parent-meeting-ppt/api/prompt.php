<?php
// 站点接口：返回完整提示词文本，供「复制全文」按钮使用 → {ok, text}
return ['text' => proto_text($site, 'prompt.md')];
