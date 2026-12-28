'use strict';

const gulp = require('gulp');
const plumber = require('gulp-plumber');
const cssnano = require('gulp-cssnano');
const terser = require('gulp-terser');

// The shipped themes are adminlte2 (admin) and public (site); there is no
// themes/default. Glob every theme and skip vendored + already-minified files.
// Re-minifying already minified files is wasteful and can corrupt them.
const IGNORE = [
	'!./themes/**/*.min.css',
	'!./themes/**/*.min.js',
	'!./themes/adminlte2/assets/bower_components/**',
];

// Minify theme stylesheets in place, preserving each theme's directory layout.
gulp.task('css', function() {
	return gulp.src([
			'./themes/*/assets/css/**/*.css',
			...IGNORE,
		])
		.pipe(plumber())
		.pipe(cssnano({ zindex: false, autoprefixer: false }))
		.pipe(gulp.dest(file => file.base));
});

// Minify theme scripts in place. Files live under assets/js, not assets/css.
gulp.task('js', function() {
	return gulp.src([
			'./themes/*/assets/js/**/*.js',
			...IGNORE,
		])
		.pipe(plumber())
		.pipe(terser())
		.pipe(gulp.dest(file => file.base));
});

// Combined task for running both passes explicitly.
gulp.task('minify', gulp.series('css', 'js'));

// `npm run build` invokes bare `gulp`, which requires a default task.
gulp.task('default', gulp.series('minify'));
