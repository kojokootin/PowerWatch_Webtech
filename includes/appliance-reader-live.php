<section class="card live-demo" aria-labelledby="demo-title">
    <div class="demo-header">
        <div>
            <h3 id="demo-title">Live demo</h3>
            <p class="muted">The simulated household meter includes every load. Appliance readers show how much individual devices use.</p>
        </div>
        <div class="demo-controls">
            <button class="btn" type="button" id="demo-toggle" disabled>Start simulation</button>
            <?php if ($activePage === 'reader'): ?>
                <button class="btn btn-secondary" type="button" id="demo-hour" disabled>Simulate one hour</button>
            <?php endif; ?>
        </div>
    </div>
    <p id="demo-status" class="muted" role="status"></p>
    <div id="demo-readings" class="demo-readings" hidden>
        <dl class="demo-values">
            <div><dt>Household meter power</dt><dd id="demo-watts"></dd></div>
            <div><dt>Household meter total</dt><dd id="demo-meter"></dd></div>
            <div><dt>Energy recorded by the meter</dt><dd id="demo-used"></dd></div>
        </dl>
        <div>
            <h3>Individual appliance readers</h3>
            <p id="demo-coverage" class="muted"></p>
            <dl id="demo-appliances" class="demo-appliances"></dl>
            <p id="demo-time" class="muted"></p>
        </div>
    </div>
    <div id="demo-graph" class="meter-comparison" hidden>
        <h4>Meter power and reader coverage</h4>
        <p class="muted">Average watts in each recent simulation interval</p>
        <div class="meter-plot">
            <span id="demo-scale" class="muted"></span>
            <div id="demo-bars" class="meter-bars" role="list" aria-label="Recent intervals, oldest to newest"></div>
        </div>
        <p class="meter-legend"><span>Appliances with readers</span><span>Usage without a reader</span></p>
    </div>
</section>
