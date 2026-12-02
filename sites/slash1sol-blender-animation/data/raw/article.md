# slash1s

- 作者: slash1s @slash1sol
- 链接: https://x.com/slash1sol/status/2114484472456397194
- 发布: Sun Oct 25 22:29:18 +0000 2026
- 快照: views=3998 likes=97 retweets=4 replies=20 quotes=1 bookmarks=49

---

This is f*cking insane...Claude Opus 5.5 + Blender + Remotion is a one-evening animation studio.

Character idea -> editable 3D scene -> finished film. 
Claude does the Blender work, you write the brief.

01 / Brief. One character, one setting, one joke. Shots and camera moves before any mesh.

02 / Connect. MCP for Blender gives Claude eyes and hands in the scene:
> claude mcp add blender uvx mcp-for-blender
> uvx mcp-for-blender install-addon
https://github.com/ahujasid/mcp-for-blender

03 / Build. Blender does the rig, keyframes and animation. Big shapes first, details after.
https://blender.org/features/animation/

04 / Light. Poly Haven, CC0 HDRIs and materials.
https://polyhaven.com/license

05 / Cut. Remotion turns footage, titles and audio into one reusable comp:
> npx skills add remotion-dev/skills
https://remotion.dev/docs/ai/skills

06 / Ship. FFmpeg for the file. Watch the real MP4, keep the .blend.
https://ffmpeg.org/ffmpeg.html

Brief -> Scene -> Light -> Camera -> Render -> Cut -> Export. Every evening, a new one.

Full guide to Opus 5.5 motion work below ↓
